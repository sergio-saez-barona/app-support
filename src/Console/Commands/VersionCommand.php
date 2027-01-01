<?php
/**
 * This file is part of ssaezba/app-support.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\AppSupport\Console\Commands;

use Ssaezba\AppSupport\Console\Command;
use Ssaezba\AppSupport\Support\Facades\Config;

/**
 * Prints the version of the application, in a form that is easy to use in scripts: no logo, no colors.
 * Without options it is "<name> version <number> (<date>)". With options (like uname) it prints only
 * what is asked, in the order name, number, date, separated by a space.
 */
class VersionCommand extends Command
{
    public function __construct()
    {
        parent::__construct();
        $this->setName("version");
        $this->setDescription("Shows the version of " . Config::get("app.info.name"));
        $this->setUsage("version [options]");
        $this->setHelp("Without options it prints the name, the version number and the date. With options it prints " .
            "only what is asked, in the order name, number and date, separated by a space.");
    }

    public function boot()
    {
        $this->loadFlags([
            "s|name" => ["description" => "Show only the name of the application"],
            "n|number" => ["description" => "Show only the version number"],
            "d|date" => ["description" => "Show only the date of the version"],
        ]);
    }

    public function execute()
    {
        $name = (string)Config::get("app.info.name");
        $number = (string)Config::get("app.info.version");
        $date = (string)Config::get("app.info.date");

        $parts = [];
        foreach (["name" => $name, "number" => $number, "date" => $date] as $option => $value) {
            if ($this->config->get($option)) {
                $parts[] = $value;
            }
        }
        if (count($parts) == 0) {
            echo "{$name} version {$number} ({$date})\n";
            return;
        }
        echo implode(" ", $parts) . "\n";
    }
}
