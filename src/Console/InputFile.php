<?php
/**
 * This file is part of ssaezba/app-support.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\AppSupport\Console;

use Ssaezba\AppSupport\Support\Facades\Log;

class InputFile extends Argument
{
    /**
     * @param string $argumentStr
     * @return bool
     */
    public function parse(string $argumentStr): bool
    {
        if (!parent::parse($argumentStr)) {
            return false;
        }

        if (!file_exists($argumentStr) || !is_readable($argumentStr)) {
            Log::error("Input file '$argumentStr' cannot be read");
            return false;
        }

        return true;
    }

}