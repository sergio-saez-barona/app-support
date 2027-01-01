<?php
/**
 * This file is part of ssaezba/app-support.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\AppSupport\Contracts;

interface CacheInterface
{
    public function set(string $key, $value);

    public function get(string $key, $default = null);

    public function isset(string $key): bool;

    public function unset(string $key);

    public function flush();
}