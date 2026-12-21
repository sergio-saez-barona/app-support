<?php

namespace Ssaezba\AppSupport\Support\Facades;

/**
 * Class Cache
 * @package Ssaezba\AppSupport\Support\Facades
 *
 * @method static set(string $key, $value);
 * @method static get(string $key, $default = null);
 * @method static isset(string $key): bool;
 * @method static unset(string $key);
 * @method static flush();
 */
class Cache extends \Ssaezba\AppSupport\Support\Facades\Facade
{
    /**
     * Get the registered name of the component.
     *
     * @return string
     */
    protected static function getFacadeAccessor(): string
    {
        return \Ssaezba\AppSupport\Contracts\CacheInterface::class;
    }
}
