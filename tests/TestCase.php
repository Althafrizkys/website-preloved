<?php

namespace Tests;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Berganti pengguna di satu test berarti berganti sesi, jadi sidik password sesi sebelumnya dilupakan.
     * Tanpa ini middleware AuthenticateSession menganggap passwordnya baru saja diganti.
     */
    public function actingAs(Authenticatable $user, $guard = null)
    {
        $this->app['session']->forget('password_hash_'.($guard ?? $this->app['auth']->getDefaultDriver()));

        return parent::actingAs($user, $guard);
    }
}
