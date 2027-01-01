<?php
/**
 * This file is part of ssaezba/app-support.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\AppSupport\Tools;

/**
 * Command line of php-bump-version: changes the version of the project in the current directory. It is
 * the PHP version of a script that did it for the alire.toml of an Ada crate.
 */
final class BumpVersionCli
{
    public const USAGE = <<<'EOT'
php-bump-version - bump the semantic version of a PHP project.

The version is read from the "version" of composer.json, and has to be of the
form MAJOR.MINOR.PATCH. At most one bump level may be requested:

    --major    MAJOR+1, MINOR and PATCH reset to 0  (1.4.2 -> 2.0.0)
    --minor    MINOR+1, PATCH reset to 0            (1.4.2 -> 1.5.0)
    --patch    PATCH+1                              (1.4.2 -> 1.4.3)

The new version is written back into composer.json, and the 'version' and the
'date' of the 'info' array of config/app.php (if it exists) are updated with
the new version and the date of today. Only those values are changed.

With --sync and no bump level, the version of composer.json is copied to
config/app.php (with the date, only if the version there was different).

With --tag, the changed files are committed (only those files, with the message
"Version X.Y.Z" or the one of --message) and the annotated git tag vX.Y.Z is created, as used by Composer and
Packagist. Without a bump level, --tag only tags the current version. Nothing is
pushed: the command to push the branch and the tag is printed.

With no option at all, the current version is printed.

Usage:
    php-bump-version [--major | --minor | --patch] [--sync] [--tag [--message TEXT]] [--date YYYY-MM-DD] [--dry-run]

Options:
    --major             bump the major component
    --minor             bump the minor component
    --patch             bump the patch component
    --sync              copy the current version to config/app.php (no bump)
    --tag               commit the changed files and create the git tag vX.Y.Z
    --message TEXT      message of the commit of --tag (default: "Version X.Y.Z")
    --date YYYY-MM-DD   date to write in config/app.php (default: today, in the
                        time zone of PHP)
    --dry-run           show what would change, without writing any file
    -h, --help          show this help and exit

It has to be run from the root of the project.
EOT;

    /** @var resource */
    private $out;
    /** @var resource */
    private $err;

    /**
     * @param resource|null $out where the messages go (the standard output by default)
     * @param resource|null $err where the errors go (the standard error by default)
     */
    public function __construct($out = null, $err = null)
    {
        $this->out = $out ?? STDOUT;
        $this->err = $err ?? STDERR;
    }

    /**
     * @param string[] $args the arguments of the command line, without the name of the program
     * @param string $dir the root of the project
     * @return int the exit code of the program: 0 if all went well
     */
    public function run(array $args, string $dir): int
    {
        try {
            return $this->execute($args, rtrim($dir, '/'));
        } catch (\InvalidArgumentException $error) {
            fwrite($this->err, 'error: ' . $error->getMessage() . "\n");

            return 1;
        }
    }

    private function execute(array $args, string $dir): int
    {
        $level = null;
        $sync = false;
        $tag = false;
        $message = null;
        $dryRun = false;
        $date = null;
        for ($i = 0; $i < count($args); $i++) {
            $arg = $args[$i];
            if (in_array($arg, ['--major', '--minor', '--patch'], true)) {
                if ($level !== null) {
                    throw new \InvalidArgumentException('only one of --major, --minor, --patch allowed');
                }
                $level = substr($arg, 2);
            } elseif ($arg === '--sync') {
                $sync = true;
            } elseif ($arg === '--tag') {
                $tag = true;
            } elseif ($arg === '--message' || str_starts_with($arg, '--message=')) {
                $message = $arg === '--message' ? ($args[++$i] ?? null) : substr($arg, strlen('--message='));
                if ($message === null || trim($message) === '') {
                    throw new \InvalidArgumentException('--message needs a text');
                }
            } elseif ($arg === '--dry-run') {
                $dryRun = true;
            } elseif ($arg === '--date' || str_starts_with($arg, '--date=')) {
                $value = $arg === '--date' ? ($args[++$i] ?? null) : substr($arg, strlen('--date='));
                if ($value === null) {
                    throw new \InvalidArgumentException('--date needs a value');
                }
                $date = $this->date($value);
            } elseif ($arg === '-h' || $arg === '--help') {
                fwrite($this->out, self::USAGE . "\n");

                return 0;
            } else {
                throw new \InvalidArgumentException("unknown argument: {$arg} (see --help)");
            }
        }

        // The current version
        $composerFile = "{$dir}/composer.json";
        if (!is_file($composerFile)) {
            throw new \InvalidArgumentException('run this from the root of the project (no composer.json here)');
        }
        $composer = file_get_contents($composerFile);
        $current = VersionBumper::readComposerVersion($composer);
        if ($current === null) {
            throw new \InvalidArgumentException('could not read the "version" of composer.json (add one, e.g. "version": "0.1.0")');
        }

        if ($level === null && !$sync && !$tag) {
            if ($date !== null) {
                throw new \InvalidArgumentException('--date needs --major, --minor, --patch or --sync');
            }
            fwrite($this->out, $current . "\n");

            return 0;
        }

        $new = $level !== null ? VersionBumper::bump($current, $level) : $current;
        VersionBumper::parse($new);

        if ($message !== null && !$tag) {
            throw new \InvalidArgumentException('--message needs --tag');
        }

        // Git is checked before anything is written
        $tagName = "v{$new}";
        if ($tag) {
            $this->checkGit($dir, $tagName);
        }

        // Everything is prepared before anything is written
        $writes = [];
        $prefix = $dryRun ? '(dry run) ' : '';
        if ($level !== null) {
            $writes[$composerFile] = VersionBumper::writeComposerVersion($composer, $new);
            fwrite($this->out, "{$prefix}Bumped version: {$current} -> {$new}   (composer.json)\n");
        }

        $configFile = "{$dir}/config/app.php";
        if (is_file($configFile) && ($level !== null || $sync)) {
            $source = file_get_contents($configFile);
            $before = VersionBumper::updateAppConfig($source, null, null);
            if (!$before['version']['found']) {
                fwrite($this->out, "{$prefix}Note: config/app.php has no 'version' in 'info': not updated\n");
            } else {
                // The date goes with a change of version (always when there is a bump)
                $changesVersion = $level !== null || $before['version']['old'] !== $new;
                $newDate = $changesVersion || $date !== null ? ($date ?? date('Y-m-d')) : null;
                $after = VersionBumper::updateAppConfig($source, $changesVersion ? $new : null, $newDate);

                $changes = [];
                if ($changesVersion) {
                    $changes[] = "version {$before['version']['old']} -> {$new}";
                }
                if ($newDate !== null && $after['date']['found']) {
                    $changes[] = "date {$after['date']['old']} -> {$newDate}";
                }
                if ($newDate !== null && !$after['date']['found']) {
                    fwrite($this->out, "{$prefix}Note: config/app.php has no 'date' in 'info': the date is not updated\n");
                }

                if ($after['source'] !== $source) {
                    $writes[$configFile] = $after['source'];
                    fwrite($this->out, "{$prefix}Updated config/app.php: " . implode(', ', $changes) . "\n");
                } else {
                    fwrite($this->out, "{$prefix}config/app.php already has the version {$new}\n");
                }
            }
        }

        if (!$dryRun) {
            foreach ($writes as $file => $content) {
                $this->write($file, $content);
            }
        }

        if ($tag) {
            $files = array_map(fn($file) => substr($file, strlen($dir) + 1), array_keys($writes));
            if (!empty($files)) {
                fwrite($this->out, "{$prefix}Committed: " . implode(', ', $files) . "\n");
                $dryRun || $this->git($dir, array_merge(['commit', '-q', '-m', $message ?? "Version {$new}", '--'], $files));
            }
            fwrite($this->out, "{$prefix}Created tag {$tagName}\n");
            $dryRun || $this->git($dir, ['tag', '-a', $tagName, '-m', "Version {$new}"]);
            $branch = trim($this->git($dir, ['rev-parse', '--abbrev-ref', 'HEAD']));
            fwrite($this->out, "To publish it: git push origin {$branch} {$tagName}\n");
        }

        return 0;
    }

    /**
     * The project has to be a git working copy, the tag must not exist and the files that are going to
     * be committed (composer.json, config/app.php) cannot have other changes
     */
    private function checkGit(string $dir, string $tagName): void
    {
        if (trim($this->git($dir, ['rev-parse', '--is-inside-work-tree'], false)) !== 'true') {
            throw new \InvalidArgumentException('--tag needs a git working copy');
        }
        if ($this->git($dir, ['tag', '--list', $tagName]) !== '') {
            throw new \InvalidArgumentException("the tag {$tagName} already exists");
        }
        $changed = $this->git($dir, ['status', '--porcelain', '--', 'composer.json', 'config/app.php']);
        if ($changed !== '') {
            throw new \InvalidArgumentException('composer.json or config/app.php have uncommitted changes: commit them first');
        }
    }

    /**
     * Runs git in the project and returns its output
     *
     * @param string[] $args
     */
    private function git(string $dir, array $args, bool $mustSucceed = true): string
    {
        $command = 'git -C ' . escapeshellarg($dir) . ' ' . implode(' ', array_map('escapeshellarg', $args)) . ' 2>&1';
        exec($command, $output, $code);
        $text = implode("\n", $output);
        if ($code !== 0 && $mustSucceed) {
            throw new \InvalidArgumentException("git {$args[0]} failed: {$text}");
        }

        return $code === 0 ? ($text === '' ? '' : $text . "\n") : '';
    }

    private function date(string $value): string
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $matches) || !checkdate((int)$matches[2], (int)$matches[3], (int)$matches[1])) {
            throw new \InvalidArgumentException("invalid date '{$value}'. Expected YYYY-MM-DD");
        }

        return $value;
    }

    /** Replaces a file, keeping its permissions (the new content is complete before it takes the place of the old one) */
    private function write(string $file, string $content): void
    {
        $temporary = $file . '.tmp' . getmypid();
        if (file_put_contents($temporary, $content) === false) {
            throw new \InvalidArgumentException("could not write {$file}");
        }
        chmod($temporary, fileperms($file) & 0777);
        if (!rename($temporary, $file)) {
            unlink($temporary);
            throw new \InvalidArgumentException("could not write {$file}");
        }
    }
}
