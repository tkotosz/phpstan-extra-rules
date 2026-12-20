<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\ExtraRules\Tests;

use LogicException;
use PHPStan\DependencyInjection\Container;

/** The package's rules PHPStan runs with a configuration: those its switches leave on. */
final class RegisteredRules
{
    /** @return list<string> the rules' class names, sorted */
    public static function in(Container $container): array
    {
        $rules = [];
        foreach ($container->getServicesByTag('phpstan.rules.rule') as $rule) {
            self::assertObject($rule);
            if (str_starts_with($rule::class, 'Tkotosz\PHPStan\ExtraRules\\')) {
                $rules[] = $rule::class;
            }
        }
        sort($rules);

        return $rules;
    }

    /** @phpstan-assert object $value */
    private static function assertObject(mixed $value): void
    {
        if (!is_object($value)) {
            throw new LogicException('a tagged service that is not an object');
        }
    }
}
