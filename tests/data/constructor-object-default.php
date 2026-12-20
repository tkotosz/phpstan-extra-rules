<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\ExtraRules\Tests\Data\ConstructorObjectDefault;

use DateTimeZone;

interface Clock
{
}

final class SystemClock implements Clock
{
}

final class Rule
{
}

enum Mode
{
    case Fast;
}

final class Reported
{
    /** @param list<Rule> $rules */
    public function __construct(
        private Clock $clock = new SystemClock(),
        DateTimeZone $zone = new DateTimeZone('UTC'),
        array $rules = [new Rule()],
    ) {
    }
}

final class ReportedAfterAValue
{
    public function __construct(int $tries = 3, private Clock $clock = new SystemClock())
    {
    }
}

final class NotReported
{
    /** @param list<string> $names */
    public function __construct(
        private ?Clock $clock = null,
        int $tries = 3,
        string $name = 'unnamed',
        array $names = [],
        Mode $mode = Mode::Fast,
    ) {
    }

    public function with(Clock $clock = new SystemClock()): self
    {
        return $this;
    }

    public static function create(Clock $clock = new SystemClock()): self
    {
        return new self();
    }
}

function make(Clock $clock = new SystemClock()): void
{
}

$anonymous = new class {
    public function __construct(private Clock $clock = new SystemClock())
    {
    }
};
