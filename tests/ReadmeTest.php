<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\ExtraRules\Tests;

use PhpParser\Node;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use Tkotosz\PHPStan\ExtraRules\ConstructorObjectDefaultRule;
use Tkotosz\PHPStan\ExtraRules\EqualsNotIdentityRule;

use function Safe\file_get_contents;
use function Safe\file_put_contents;
use function Safe\preg_match;
use function Safe\tempnam;
use function Safe\unlink;

/**
 * The README's example, analysed with every rule: the first ```php block starting with `<?php`.
 * Each line ending in `// reported: <identifier>` is reported with that identifier, and no other
 * line is.
 *
 * @extends RuleTestCase<Rule<Node>>
 */
final class ReadmeTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new AllOf([new EqualsNotIdentityRule(), new ConstructorObjectDefaultRule()]);
    }

    public function testTheExampleIsReportedAsShown(): void
    {
        $readme = file_get_contents(__DIR__ . '/../README.md');
        if (preg_match('/```php\n(<\?php\n.*?)```/s', $readme, $match) !== 1) {
            self::fail('no example');
        }
        self::assertArrayHasKey(1, $match);
        $code = $match[1];

        $expected = [];
        foreach (explode("\n", $code) as $index => $line) {
            if (preg_match('~// reported: (\S+)$~', $line, $reported) === 1) {
                self::assertArrayHasKey(1, $reported);
                $expected[] = ($index + 1) . ': ' . $reported[1];
            }
        }
        self::assertNotSame([], $expected, 'the example shows nothing reported');

        // PHPStan analyses a file by its name: the example is written beside the empty file tempnam() made
        $reserved = tempnam(sys_get_temp_dir(), 'readme');
        $file = $reserved . '.php';
        file_put_contents($file, $code);
        try {
            // only declarations: loaded, so PHPStan finds its classes (nothing autoloads them)
            require_once $file;
            $errors = $this->gatherAnalyserErrors([$file]);
        } finally {
            unlink($file);
            unlink($reserved);
        }

        $actual = [];
        foreach ($errors as $error) {
            $actual[] = $error->getLine() . ': ' . $error->getIdentifier();
        }
        self::assertSame($expected, $actual);
    }
}
