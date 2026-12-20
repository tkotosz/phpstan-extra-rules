<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\ExtraRules\Tests;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use Tkotosz\PHPStan\ExtraRules\ConstructorObjectDefaultRule;

/**
 * Every case of tests/data/constructor-object-default.php: what is reported, and (by its absence
 * from the list) what is not.
 *
 * @extends RuleTestCase<ConstructorObjectDefaultRule>
 */
final class ConstructorObjectDefaultRuleTest extends RuleTestCase
{
    private const string DATA = 'Tkotosz\PHPStan\ExtraRules\Tests\Data\ConstructorObjectDefault\\';

    protected function getRule(): Rule
    {
        return new ConstructorObjectDefaultRule();
    }

    public function testNoConstructorParameterDefaultsToAnObject(): void
    {
        $this->analyse([__DIR__ . '/data/constructor-object-default.php'], [
            // a dependency, promoted
            [self::message('clock', self::DATA . 'Reported'), 30],
            // a value, not promoted
            [self::message('zone', self::DATA . 'Reported'), 31],
            // an object inside the default
            [self::message('rules', self::DATA . 'Reported'), 32],
            // after a parameter whose default is a value
            [self::message('clock', self::DATA . 'ReportedAfterAValue'), 39],
            // an anonymous class's constructor
            [self::message('clock', 'class@anonymous'), 72],
        ]);
    }

    private static function message(string $parameter, string $class): string
    {
        return "Parameter \${$parameter} of {$class}::__construct() defaults to a new object: make it required,"
            . ' the caller gives it.';
    }
}
