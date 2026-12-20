<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\ExtraRules\Tests;

use PHPStan\Testing\PHPStanTestCase;
use Tkotosz\PHPStan\ExtraRules\EqualsNotIdentityRule;

/** A rule's switch set to false (tests/config/one-rule-off.neon): that rule doesn't run. */
final class OneRuleOffTest extends PHPStanTestCase
{
    public function testARuleSwitchedOffDoesNotRun(): void
    {
        self::assertSame([EqualsNotIdentityRule::class], RegisteredRules::in(self::getContainer()));
    }

    /** @return list<string> */
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../extension.neon', __DIR__ . '/config/one-rule-off.neon'];
    }
}
