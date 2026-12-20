<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\ExtraRules;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\BinaryOp\Identical;
use PhpParser\Node\Expr\BinaryOp\NotIdentical;
use PhpParser\Node\Expr\Variable;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\Type;

/**
 * Value objects compared with `equals()`, not `===`: two objects holding the same value are
 * equal, not identical. Reported: `===` and `!==` between two objects of which one has a public,
 * non-static `equals()` method (for a union type, every member). Allowed: `$this` compared inside
 * a class's own `equals()`, a shortcut that is identity on purpose. Objects without `equals()` and
 * enums are compared by identity by design.
 *
 * @implements Rule<BinaryOp>
 */
final class EqualsNotIdentityRule implements Rule
{
    public function getNodeType(): string
    {
        return BinaryOp::class;
    }

    /** @return list<IdentifierRuleError> */
    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node instanceof Identical && !$node instanceof NotIdentical) {
            return [];
        }
        if (self::isShortcutInEquals($node, $scope)) {
            return [];
        }

        $left = $scope->getType($node->left);
        $right = $scope->getType($node->right);
        if (!$left->isObject()->yes() || !$right->isObject()->yes()) {
            return [];
        }
        $valueObject = self::valueObject($left, $scope) ?? self::valueObject($right, $scope);
        if ($valueObject === null) {
            return [];
        }

        $operator = $node->getOperatorSigil();
        $instead = $node instanceof Identical ? '$a->equals($b)' : '!$a->equals($b)';

        return [
            RuleErrorBuilder::message(
                "Value objects are compared with equals(), not {$operator}: {$valueObject} has equals(),"
                . " write {$instead}.",
            )->identifier('extraRules.equalsNotIdentity')->build(),
        ];
    }

    /**
     * The type's classes as written in a message (`$this` too) when every object it can be has a public, non-static
     * `equals()`, and it is not an enum; null otherwise. An interface declaring `equals()` is
     * reported though an enum could implement it: it asks to be compared with `equals()`.
     */
    private static function valueObject(Type $type, Scope $scope): ?string
    {
        if ($type->isEnum()->yes() || !$type->hasMethod('equals')->yes()) {
            return null;
        }
        $equals = $type->getMethod('equals', $scope);
        if (!$equals->isPublic() || $equals->isStatic()) {
            return null;
        }

        return implode('|', $type->getObjectClassNames());
    }

    /**
     * `$this === $other` (or the other way round) inside a method named `equals()`, in any case as
     * PHP's method names. Only a class's code has `$this`.
     */
    private static function isShortcutInEquals(Identical|NotIdentical $node, Scope $scope): bool
    {
        $function = $scope->getFunction();
        if ($function === null || strtolower($function->getName()) !== 'equals') {
            return false;
        }

        return self::isThis($node->left) || self::isThis($node->right);
    }

    private static function isThis(Expr $expression): bool
    {
        return $expression instanceof Variable && $expression->name === 'this';
    }
}
