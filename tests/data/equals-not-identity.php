<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\ExtraRules\Tests\Data\EqualsNotIdentity;

use Closure;

final readonly class EmailAddress
{
    public function __construct(private string $address)
    {
    }

    public function equals(self $other): bool
    {
        // the shortcut, identity on purpose: allowed, either way round
        return $this === $other || $other === $this || $this->address === $other->address;
    }

    public function isSameObject(self $other): bool
    {
        // $this, but not in equals(): reported
        return $this === $other;
    }
}

final readonly class CapitalizedEquals
{
    // PHP's method names have no case: this is equals(), and the shortcut is allowed
    public function Equals(self $other): bool
    {
        return $this === $other;
    }
}

interface Value
{
    public function equals(self $other): bool;
}

abstract readonly class Money implements Value
{
    public function equals(Value $other): bool
    {
        return $other instanceof self;
    }
}

final readonly class Euros extends Money
{
}

final readonly class Person
{
    public function __construct(public EmailAddress $email)
    {
    }

    public function equals(self $other): bool
    {
        // inside equals(), but not $this: the parts are value objects, compared with equals()
        $mine = $this->email;

        return $this->email === $other->email || $mine === $other->email;
    }
}

final class Service
{
}

final class StaticEquals
{
    public static function equals(self $a, self $b): bool
    {
        return true;
    }
}

final class PrivateEquals
{
    private function equals(self $other): bool
    {
        return $this === $other;
    }
}

enum Status
{
    case Active;
    case Closed;

    public function equals(self $other): bool
    {
        return $this === $other;
    }
}

final class Comparisons
{
    public function reported(EmailAddress $a, EmailAddress $b, Euros $euros, Value $value, object $any): void
    {
        $a === $b;
        $a !== $b;
        $euros === $euros;
        $value === $value;
        $a === $any;
    }

    public function reportedForUnions(EmailAddress|Euros $either, EmailAddress $a): void
    {
        $either === $a;
    }

    public function notReported(
        EmailAddress $a,
        ?EmailAddress $maybe,
        EmailAddress|Service $mixed,
        Service $service,
        StaticEquals $static,
        PrivateEquals $private,
        Status $status,
        Closure $closure,
        string $text,
    ): void {
        $a === null;
        $maybe === null;
        $a === $text;
        $mixed === $service;
        $service === $service;
        $static === $static;
        $private === $private;
        $status === Status::Active;
        $closure === $closure;
    }
}
