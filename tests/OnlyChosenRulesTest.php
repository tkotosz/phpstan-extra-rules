<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\ExtraRules\Tests;

use PHPStan\Testing\PHPStanTestCase;
use Tkotosz\PHPStan\ExtraRules\EqualsNotIdentityRule;

/** allRules: false and one switch true (tests/config/only-chosen-rules.neon): only that rule runs. */
final class OnlyChosenRulesTest extends PHPStanTestCase
{
    public function testOnlyTheRulesSwitchedBackOnRun(): void
    {
        self::assertSame([EqualsNotIdentityRule::class], RegisteredRules::in(self::getContainer()));
    }

    /** @return list<string> */
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../extension.neon', __DIR__ . '/config/only-chosen-rules.neon'];
    }
}
