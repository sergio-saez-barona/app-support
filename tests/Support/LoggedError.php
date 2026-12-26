<?php
/**
 * This file is part of ssaezba/app-support.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\AppSupport\Tests\Support;

/**
 * Thrown by TestLogger instead of ending the process, when the application logs a fatal error
 */
final class LoggedError extends \RuntimeException
{
    public function __construct(string $message, public readonly string $level)
    {
        parent::__construct($message);
    }
}
