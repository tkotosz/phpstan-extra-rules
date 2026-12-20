# tkotosz/phpstan-extra-rules

A PHPStan extension (`src/`, namespace `Tkotosz\PHPStan\ExtraRules\`): rules PHPStan, its strict
rules and the usual extensions don't have, each on by default with its own switch
(`extension.neon`: `extraRules.<switch>`, registered through `conditionalTags`; `allRules` turns
them all off). At run time it needs `phpstan/phpstan` only. A new rule gets: its class in `src/`,
its switch and `conditionalTags` entry in `extension.neon` (and the schema), an identifier
`extraRules.<name>`, a fixture in `tests/data/` with every case reported and not reported, a
`RuleTestCase`, its line in `AllRulesOnTest`, and its section in the README.

- Install: `composer install` (`composer.lock` is not committed: CI resolves the dependencies
  fresh, highest and lowest).
- Tests: `vendor/bin/phpunit`: each rule on its fixture (`tests/data/`, autoloaded by classmap
  so PHPStan knows their classes), the switches (one test class per configuration in
  `tests/config/`: PHPStan builds one container per set of files), and `tests/ReadmeTest.php`,
  which analyses the README's example: a line ending in `// reported: <identifier>` is reported
  with it, no other line is.
- Static analysis: `vendor/bin/phpstan analyse` (level max, `src/` and `tests/` but not
  `tests/data/`; with the deprecation rules, the PHPUnit extension, the strict rules, `?:`
  allowed, and this package's own rules).
- Code style: `vendor/bin/phpcs` (PSR-12, and classes imported with `use`, root-namespace ones too),
  `vendor/bin/phpcbf` fixes what it reports.
- Mutation testing: `infection` with pcov or Xdebug (CI: PHP 8.4 with pcov); at least the share
  of covered mutants set in `infection.json5` must be caught. In CI a pull request mutates only
  the lines it changes (`--git-diff-lines --git-diff-base=origin/main
  --ignore-msi-with-no-mutations`, the same locally on a branch); a push to `main` and the weekly
  run mutate all of `src/`, and an escaped mutant found there is fixed in a pull request of its
  own. Without pcov locally, after
  `composer install`, in a container working on a copy (nothing written back):

  ```sh
  docker run --rm -v "$PWD":/src:ro php:8.4-cli sh -c '
    pecl install pcov >/dev/null 2>&1 && docker-php-ext-enable pcov
    curl -fsSL -o /usr/local/bin/infection https://github.com/infection/infection/releases/latest/download/infection.phar
    chmod +x /usr/local/bin/infection && cp -r /src /work && cd /work
    infection --threads=max --no-progress --show-mutations'
  ```
- CI (`.github/workflows/ci.yml`): its job names are the required checks of the "CI must pass"
  ruleset; renaming a job or changing the matrix means updating the ruleset.

## GitHub setup

Keep both Dependabot workflows with `.github/dependabot.yml`. After pushing `main`, compare
CI job names with the package ruleset and run `bash .github/setup-dependabot.sh <ruleset.json>`.
The script checks required jobs before enabling alerts, automatic security updates and
auto-merge. The failure workflow mentions the owner on a failing Dependabot pull request.
