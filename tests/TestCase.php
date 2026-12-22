<?php
namespace Tests;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Switching person inside one test means a different browser: drop the password hash that
     * auth.session keeps for the previous one (in the app, signing out invalidates the session).
     */
    public function actingAs(Authenticatable $user, $guard = null)
    {
        $this->app['session']->forget('password_hash_web');
        return parent::actingAs($user, $guard);
    }
}
