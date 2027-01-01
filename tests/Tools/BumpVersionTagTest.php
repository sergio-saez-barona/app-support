<?php
/**
 * This file is part of ssaezba/app-support.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\AppSupport\Tests\Tools;

use Ssaezba\AppSupport\Tools\BumpVersionCli;
use PHPUnit\Framework\TestCase;

/**
 * php-bump-version --tag: commit of the changed files and git tag, in a temporary git repository
 */
final class BumpVersionTagTest extends TestCase
{
    private const COMPOSER = "{\n  \"name\": \"acme/tool\",\n  \"version\": \"1.4.2\"\n}\n";
    private const APP = "<?php\nreturn [\n    'info' => [\n        'version' => '1.4.2',\n        'date' => '2026-11-10',\n    ],\n];\n";

    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/bump-version-tag-tests-' . bin2hex(random_bytes(6));
        mkdir($this->dir . '/config', 0777, true);
        file_put_contents($this->dir . '/composer.json', self::COMPOSER);
        file_put_contents($this->dir . '/config/app.php', self::APP);
        file_put_contents($this->dir . '/README.md', "readme\n");
        $this->sh('git init -q -b main');
        $this->sh('git config user.email test@example.com');
        $this->sh('git config user.name Test');
        $this->sh('git add -A');
        $this->sh('git commit -q -m Initial');
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->dir));
    }

    private function sh(string $command): string
    {
        exec('cd ' . escapeshellarg($this->dir) . ' && ' . $command . ' 2>&1', $output);

        return implode("\n", $output);
    }

    /**
     * @param string[] $args
     * @return array{int, string, string}
     */
    private function cli(array $args): array
    {
        $out = fopen('php://memory', 'w+');
        $err = fopen('php://memory', 'w+');
        $code = (new BumpVersionCli($out, $err))->run($args, $this->dir);
        rewind($out);
        rewind($err);

        return [$code, stream_get_contents($out), stream_get_contents($err)];
    }

    public function testBumpAndTagCommitsTheVersionFilesAndCreatesTheTag(): void
    {
        file_put_contents($this->dir . '/README.md', "changed, not committed\n");

        [$code, $out, $err] = $this->cli(['--minor', '--tag', '--date', '2026-12-31']);

        $this->assertSame(0, $code, $err);
        $this->assertStringContainsString('Created tag v1.5.0', $out);
        $this->assertStringContainsString('git push origin main v1.5.0', $out);
        $this->assertSame('v1.5.0', $this->sh('git tag --list'));
        $this->assertSame('Version 1.5.0', $this->sh('git log -1 --format=%s'));
        $this->assertSame("composer.json\nconfig/app.php", $this->sh('git show --name-only --format= HEAD'));
        // Other changes are not committed
        $this->assertSame(' M README.md', $this->sh('git status --porcelain'));
        $this->assertSame('v1.5.0', $this->sh('git describe --tags --exact-match HEAD'));
    }

    public function testTagAloneTagsTheCurrentVersionWithoutCommitting(): void
    {
        [$code, $out] = $this->cli(['--tag']);

        $this->assertSame(0, $code);
        $this->assertStringNotContainsString('Committed', $out);
        $this->assertSame('v1.4.2', $this->sh('git tag --list'));
        $this->assertSame('Initial', $this->sh('git log -1 --format=%s'));
        $this->assertSame(self::COMPOSER, file_get_contents($this->dir . '/composer.json'));
    }

    public function testAnExistingTagIsAnErrorAndNothingIsWritten(): void
    {
        $this->sh('git tag v1.4.3');

        [$code, , $err] = $this->cli(['--patch', '--tag']);

        $this->assertSame(1, $code);
        $this->assertStringContainsString('the tag v1.4.3 already exists', $err);
        $this->assertSame(self::COMPOSER, file_get_contents($this->dir . '/composer.json'));
    }

    public function testUncommittedChangesInTheVersionFilesAreAnError(): void
    {
        file_put_contents($this->dir . '/composer.json', str_replace('acme/tool', 'acme/other', self::COMPOSER));

        [$code, , $err] = $this->cli(['--patch', '--tag']);

        $this->assertSame(1, $code);
        $this->assertStringContainsString('uncommitted changes', $err);
        $this->assertSame('', $this->sh('git tag --list'));
    }

    public function testDryRunDoesNotCommitNorTag(): void
    {
        [$code, $out] = $this->cli(['--major', '--tag', '--dry-run']);

        $this->assertSame(0, $code);
        $this->assertStringContainsString('(dry run) Created tag v2.0.0', $out);
        $this->assertSame('', $this->sh('git tag --list'));
        $this->assertSame(self::COMPOSER, file_get_contents($this->dir . '/composer.json'));
    }

    public function testTagNeedsAGitWorkingCopy(): void
    {
        exec('rm -rf ' . escapeshellarg($this->dir . '/.git'));

        [$code, , $err] = $this->cli(['--tag']);

        $this->assertSame(1, $code);
        $this->assertStringContainsString('--tag needs a git working copy', $err);
    }

    public function testTheMessageOfTheCommitCanBeGiven(): void
    {
        [$code, , $err] = $this->cli(['--patch', '--tag', '--message', 'Release 1.4.3: fixes']);

        $this->assertSame(0, $code, $err);
        $this->assertSame('Release 1.4.3: fixes', $this->sh('git log -1 --format=%s'));
        $this->assertSame('v1.4.3', $this->sh('git tag --list'));
    }

    public function testMessageNeedsTag(): void
    {
        [$code, , $err] = $this->cli(['--patch', '--message', 'Text']);

        $this->assertSame(1, $code);
        $this->assertStringContainsString('--message needs --tag', $err);
    }
}
