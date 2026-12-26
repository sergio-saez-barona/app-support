<?php
/**
 * This file is part of ssaezba/app-support.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\AppSupport\Contracts;

interface Config
{
    public function reference(string $path): static;

    public function set(string $key, mixed $value);

    public function get(string $key, mixed $default = null);

    public function isset(string $key): bool;

    public function unset(string $key);

    public function load(string $config, string $alias = "");
}