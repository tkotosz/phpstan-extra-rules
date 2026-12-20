<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\ExtraRules\Tests;

use PHPStan\Testing\PHPStanTestCase;
use Tkotosz\PHPStan\ExtraRules\ConstructorObjectDefaultRule;
use Tkotosz\PHPStan\ExtraRules\EqualsNotIdentityRule;

/** extension.neon on its own: every rule runs. */
final class AllRulesOnTest extends PHPStanTestCase
{
    public function testEveryRuleIsOnByDefault(): void
    {
        self::assertSame(
            [ConstructorObjectDefaultRule::class, EqualsNotIdentityRule::class],
            RegisteredRules::in(self::getContainer()),
        );
    }

    /** @return list<string> */
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../extension.neon'];
    }
}
