<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\ExtraRules;

use PhpParser\Node;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * No object as a constructor parameter's default: every dependency is required, the caller (a
 * container, a test) gives it. Reported: a constructor parameter, promoted or not, whose default
 * makes an object with `new`, anywhere in it (`[new Rule()]` too). Scalar, array, `null` and
 * enum-case defaults are values, and other methods' defaults are their API's choice.
 *
 * @implements Rule<ClassMethod>
 */
final class ConstructorObjectDefaultRule implements Rule
{
    public function getNodeType(): string
    {
        return ClassMethod::class;
    }

    /** @return list<IdentifierRuleError> */
    public function processNode(Node $node, Scope $scope): array
    {
        if ($node->name->toLowerString() !== '__construct') {
            return [];
        }

        $classReflection = $scope->getClassReflection();
        $class = $classReflection === null || $classReflection->isAnonymous()
            ? 'class@anonymous'
            : $classReflection->getDisplayName();
        $errors = [];
        foreach ($node->params as $parameter) {
            if ($parameter->default === null || !self::makesAnObject($parameter->default)) {
                continue;
            }
            $name = $parameter->var instanceof Variable && is_string($parameter->var->name)
                ? $parameter->var->name
                : '?';
            $errors[] = RuleErrorBuilder::message(
                "Parameter \${$name} of {$class}::__construct() defaults to a new object: make it required,"
                . ' the caller gives it.',
            )
                ->identifier('extraRules.constructorObjectDefault')
                ->line($parameter->getStartLine())
                ->build();
        }

        return $errors;
    }

    private static function makesAnObject(Node $default): bool
    {
        return new NodeFinder()->findFirstInstanceOf($default, New_::class) !== null;
    }
}
