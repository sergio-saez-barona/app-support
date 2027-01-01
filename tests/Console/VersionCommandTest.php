<?php
/**
 * This file is part of ssaezba/app-support.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\AppSupport\Tests\Console;

use Ssaezba\AppSupport\Tests\AppTestCase;

/**
 * The version command: the name, the number and the date of the application, like uname
 */
final class VersionCommandTest extends AppTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->boot(['commands' => []], ['info' => [
            'name' => 'Ada TTS support tool',
            'version' => '0.12.2',
            'date' => '2026-12-01',
            'brief' => 'A tool.',
            'authors' => ['Somebody'],
        ]]);
    }

    public function testWithoutOptionsShowsNameNumberAndDate(): void
    {
        $this->assertSame("Ada TTS support tool version 0.12.2 (2026-12-01)\n", $this->runCommand(['version']));
    }

    public function testNumberOnly(): void
    {
        $this->assertSame("0.12.2\n", $this->runCommand(['version', '--number']));
        $this->assertSame("0.12.2\n", $this->runCommand(['version', '-n']));
    }

    public function testDateOnly(): void
    {
        $this->assertSame("2026-12-01\n", $this->runCommand(['version', '--date']));
        $this->assertSame("2026-12-01\n", $this->runCommand(['version', '-d']));
    }

    public function testNameOnly(): void
    {
        $this->assertSame("Ada TTS support tool\n", $this->runCommand(['version', '--name']));
        $this->assertSame("Ada TTS support tool\n", $this->runCommand(['version', '-s']));
    }

    public function testSeveralOptionsAreShownInTheFixedOrder(): void
    {
        $this->assertSame("0.12.2 2026-12-01\n", $this->runCommand(['version', '--date', '--number']));
        $this->assertSame("Ada TTS support tool 0.12.2\n", $this->runCommand(['version', '--number', '--name']));
        $this->assertSame("Ada TTS support tool 0.12.2 2026-12-01\n", $this->runCommand(['version', '-d', '-n', '-s']));
    }

    public function testOutputHasNoLogoNorColors(): void
    {
        ob_start();
        $this->console->parseCommand(['app', 'version'])->execute();
        $raw = ob_get_clean();
        $this->assertSame($this->withoutColors($raw), $raw);
        $this->assertSame(1, substr_count($raw, "\n"));
    }

    public function testIsABuiltInCommandThatIsListed(): void
    {
        $this->assertArrayHasKey('version', $this->console->getCommands());
    }
}
