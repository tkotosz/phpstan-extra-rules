# PHPStan extra rules

[![License](https://poser.pugx.org/tkotosz/phpstan-extra-rules/license)](https://packagist.org/packages/tkotosz/phpstan-extra-rules)
[![Latest Stable Version](https://poser.pugx.org/tkotosz/phpstan-extra-rules/version)](https://packagist.org/packages/tkotosz/phpstan-extra-rules)
[![CI](https://github.com/tkotosz/phpstan-extra-rules/actions/workflows/ci.yml/badge.svg)](https://github.com/tkotosz/phpstan-extra-rules/actions/workflows/ci.yml)

PHPStan rules that PHPStan itself, [phpstan-strict-rules](https://github.com/phpstan/phpstan-strict-rules)
and the usual extensions don't have:

- **Value objects are compared with `equals()`**, not `===`.
- **No object as a constructor parameter's default**: every dependency is required.

Every rule is on once the extension is installed. Each can be turned off on its own.

```php
<?php

interface Clock
{
    public function now(): DateTimeImmutable;
}

final class SystemClock implements Clock
{
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable();
    }
}

final readonly class EmailAddress
{
    private function __construct(private string $address)
    {
    }

    public static function from(string $address): self
    {
        return new self(strtolower($address));
    }

    public function equals(self $other): bool
    {
        return $this === $other || $this->address === $other->address;
    }
}

final readonly class SignUp
{
    public function __construct(
        private Clock $clock = new SystemClock(), // reported: extraRules.constructorObjectDefault
    ) {
    }

    public function isTaken(EmailAddress $address, EmailAddress $taken): bool
    {
        return $address === $taken; // reported: extraRules.equalsNotIdentity
    }
}
```

## The rules

### Value objects are compared with `equals()`

Two `EmailAddress` objects made from the same text are the same address, yet `===` says they
differ: it compares which object, not what it holds. A class with an `equals()` method says how it
is compared.

- **Reported:** `$a === $b` and `$a !== $b` where both sides are objects and at least one side's
  type has a public, non-static `equals()` method: declared, inherited, or from an interface. For
  a union type, every member must have it.
- **Not reported:**
  - `$this` compared inside the class's own `equals()`: the shortcut `$this === $other` is
    identity on purpose;
  - objects without `equals()`, such as services, exceptions and syntax nodes, where identity is
    what is meant;
  - enums, compared with `===` by design;
  - a comparison with `null`, or with anything that may not be an object.
- **Identifier:** `extraRules.equalsNotIdentity`. **Switch:** `equalsNotIdentity`.

### No object as a constructor parameter's default

A default object hides a dependency: a `NullLogger` nobody configured, a system clock where a test
wanted its own. Every dependency is required; the caller, a container or a test, gives it.

- **Reported:** a constructor parameter, promoted or not, whose default makes an object with `new`,
  anywhere in it (`[new Rule()]` too). Values count: a default time zone is configuration the
  caller should give.
- **Not reported:** scalar, array, `null` and enum-case defaults; a `new` default on any other
  method or function, where it is that API's choice.
- **Identifier:** `extraRules.constructorObjectDefault`. **Switch:** `constructorObjectDefault`.

## Installation

```sh
composer require --dev tkotosz/phpstan-extra-rules
```

With [phpstan/extension-installer](https://github.com/phpstan/extension-installer) it is picked up
by itself. Otherwise include it in `phpstan.neon`:

```neon
includes:
    - vendor/tkotosz/phpstan-extra-rules/extension.neon
```

## Configuration

Every rule is on. Turn one off with its switch:

```neon
parameters:
    extraRules:
        constructorObjectDefault: false
```

Or turn them all off and name the ones you want:

```neon
parameters:
    extraRules:
        allRules: false
        equalsNotIdentity: true
```

Where a rule is right in general but not on one line, silence that line and say why:

```php
// @phpstan-ignore extraRules.equalsNotIdentity (the same instance is what is asked)
if ($cached === $value) {
```

## Development

```sh
composer install
vendor/bin/phpunit           # the rules on their cases in tests/data/, the switches, and the example above
vendor/bin/phpstan analyse   # level max, the strict rules, and these rules on their own code
vendor/bin/phpcs             # code style (PSR-12); vendor/bin/phpcbf fixes it
infection --threads=max      # mutation testing, with pcov or Xdebug
```

## License

MIT, see [LICENSE](LICENSE).
