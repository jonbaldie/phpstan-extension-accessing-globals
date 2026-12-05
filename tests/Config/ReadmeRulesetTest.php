<?php

declare(strict_types=1);

namespace AccessingGlobals\Tests\Config;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Locks the README's ruleset lists to the shipped config files, so that a
 * rule registered in a ruleset cannot be silently omitted from the docs
 * a user would copy into their own phpstan.neon (issue #147).
 */
class ReadmeRulesetTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function rulesets(): iterable
    {
        yield 'default' => ['config/rules.neon', '### Default (Pragmatic) Rules'];
        yield 'strict' => ['config/rules-strict.neon', '### Strict Rules'];
        yield 'opinionated' => ['config/rules-opinionated.neon', '### Opinionated Rules'];
    }

    #[DataProvider('rulesets')]
    public function testEveryRuleRegisteredInARulesetIsListedInItsReadmeSection(string $config, string $heading): void
    {
        $identifiers = $this->registeredIdentifiers($config);
        $this->assertNotEmpty($identifiers, sprintf('%s registers no rules.', $config));

        $section = $this->readmeSection($heading);

        foreach ($identifiers as $identifier) {
            $this->assertReadmeNamesRule($section, $identifier, sprintf('%s registers `%s` but the README %s section does not list it.', $config, $identifier, $heading));
        }
    }

    public function testFeaturesListNamesEveryRegisteredRule(): void
    {
        $identifiers = [];

        foreach (['config/rules.neon', 'config/rules-strict.neon', 'config/rules-opinionated.neon'] as $config) {
            $identifiers = [...$identifiers, ...$this->registeredIdentifiers($config)];
        }

        $identifiers = array_values(array_unique($identifiers));
        $this->assertNotEmpty($identifiers);

        $section = $this->readmeSection('## Features');

        foreach ($identifiers as $identifier) {
            $this->assertReadmeNamesRule($section, $identifier, sprintf('The README Features list does not name `%s`.', $identifier));
        }
    }

    /**
     * The README spells the global/superglobal rules camelCase
     * (`neverAccessGlobals`) and the opinionated rules as their class
     * names (`ForbidUsingGlobalConstants`); either spelling counts.
     */
    private function assertReadmeNamesRule(string $section, string $identifier, string $message): void
    {
        $names = array_unique([lcfirst($identifier), $identifier]);
        $named = false;

        foreach ($names as $name) {
            $named = $named || str_contains($section, '`' . $name . '`');
        }

        $this->assertTrue($named, $message);
    }

    /**
     * @return list<string> rule class base names, without the `Rule` suffix
     */
    private function registeredIdentifiers(string $config): array
    {
        $root = dirname(__DIR__, 2);
        $neon = (string) file_get_contents($root . '/' . $config);

        preg_match_all('/class:\s+AccessingGlobals\\\\Rules\\\\(\w+Rule)\b/', $neon, $matches);

        return array_map(
            static fn (string $class): string => substr($class, 0, -4),
            $matches[1],
        );
    }

    private function readmeSection(string $heading): string
    {
        $root = dirname(__DIR__, 2);
        $readme = (string) file_get_contents($root . '/README.md');

        $matched = preg_match(
            '/' . preg_quote($heading, '/') . '(.*?)(?=\n#{2,3} |\z)/s',
            $readme,
            $matches,
        );

        $this->assertSame(1, $matched, sprintf('README section "%s" not found.', $heading));

        return $matches[1];
    }
}
