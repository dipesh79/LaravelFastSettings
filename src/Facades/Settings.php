<?php

namespace Dipesh79\LaravelFastSettings\Facades;

use Illuminate\Support\Facades\Facade;

class Settings extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'laravel-fast-settings';
    }
}
