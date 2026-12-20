<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\ExtraRules\Tests;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use Tkotosz\PHPStan\ExtraRules\EqualsNotIdentityRule;

/**
 * Every case of tests/data/equals-not-identity.php: what is reported, and (by its absence from
 * the list) what is not.
 *
 * @extends RuleTestCase<EqualsNotIdentityRule>
 */
final class EqualsNotIdentityRuleTest extends RuleTestCase
{
    private const string DATA = 'Tkotosz\PHPStan\ExtraRules\Tests\Data\EqualsNotIdentity\\';

    protected function getRule(): Rule
    {
        return new EqualsNotIdentityRule();
    }

    public function testValueObjectsAreComparedWithEquals(): void
    {
        $this->analyse([__DIR__ . '/data/equals-not-identity.php'], [
            // $this, but not in equals()
            [self::identical('EmailAddress'), 24],
            // inside equals(), but comparing parts, not $this: a property, a variable
            [self::identical('EmailAddress'), 65],
            [self::identical('EmailAddress'), 65],
            // declared, both operators
            [self::identical('EmailAddress'), 104],
            [self::notIdentical('EmailAddress'), 105],
            // inherited from an abstract class
            [self::identical('Euros'), 106],
            // from an interface
            [self::identical('Value'), 107],
            // one side is a value object, the other any object
            [self::identical('EmailAddress'), 108],
            // a union of which every member has equals()
            [self::identical('EmailAddress', '|' . self::DATA . 'Euros'), 113],
        ]);
    }

    private static function identical(string $class, string $more = ''): string
    {
        return 'Value objects are compared with equals(), not ===: ' . self::DATA . $class . $more
            . ' has equals(), write $a->equals($b).';
    }

    private static function notIdentical(string $class): string
    {
        return 'Value objects are compared with equals(), not !==: ' . self::DATA . $class
            . ' has equals(), write !$a->equals($b).';
    }
}
