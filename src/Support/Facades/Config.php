<?php
/**
 * This file is part of ssaezba/app-support.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\AppSupport\Support\Facades;

/**
 * Class Config
 * @package Ssaezba\AppSupport\Support\Facades
 *
 * @method static set(string $key, $value);
 * @method static get(string $key, $default = null);
 * @method static isset(string $key): bool;
 * @method static unset(string $key);
 * @method static load(string $config, string $alias = null);
 */
class Config extends Facade
{
    /**
     * Get the registered name of the component.
     *
     * @return string
     */
    protected static function getFacadeAccessor(): string
    {
        return \Ssaezba\AppSupport\Contracts\Config::class;
    }
}
