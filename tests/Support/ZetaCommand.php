<?php
/**
 * This file is part of ssaezba/app-support.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\AppSupport\Tests\Support;

use Ssaezba\AppSupport\Console\Command;

/**
 * Command of the tests that does nothing, to have commands to list
 */
final class ZetaCommand extends Command
{
    public function __construct()
    {
        parent::__construct();

        $this->setName("zeta");
        $this->setDescription("Does the last thing");
    }

    public function boot()
    {
    }

    public function execute()
    {
    }
}
