<?php

namespace Ditscheri\ThrottleSnooping\Tests;

use Illuminate\Auth\GenericUser;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;

class AuthenticatedSnoopingTest extends TestCase
{
    public function getEnvironmentSetUp($app)
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
        $app['config']->set('auth.providers.users', ['driver' => 'generic']);
        $app['config']->set('session.driver', 'file');
    }

    protected function setUp(): void
    {
        parent::setUp();

        Auth::provider('generic', fn () => new class () implements UserProvider {
            public function retrieveById($identifier)
            {
                return new GenericUser(['id' => $identifier, 'password' => '']);
            }

            public function retrieveByToken($identifier, $token)
            {
            }

            public function updateRememberToken($user, $token)
            {
            }

            public function retrieveByCredentials(array $credentials)
            {
            }

            public function validateCredentials($user, array $credentials)
            {
            }

            public function rehashPasswordIfRequired($user, array $credentials, bool $force = false)
            {
            }
        });

        Route::middleware('web')->get('/login', fn () => Auth::loginUsingId(42) ? 'ok' : 'failed');
        Route::middleware('web')->get('/forbidden', fn () => abort(403));
    }

    #[Test]
    public function it_blocks_authenticated_users_logged_in_via_session()
    {
        $cookieName = config('session.cookie');
        $sessionId = $this->get('/login')->assertOk()->getCookie($cookieName)->getValue();
        $this->withCookie($cookieName, $sessionId);

        for ($i = 0; $i < 6; $i++) {
            $this->freshRequestState();
            $this->get('/forbidden')->assertStatus(403);
        }

        $this->freshRequestState();
        $this->get('/forbidden')->assertStatus(429);
    }

    /**
     * Simulate a new HTTP request: nothing is resolved before the session is started.
     */
    protected function freshRequestState(): void
    {
        $this->app['auth']->forgetGuards();
        $this->app['session']->forgetDrivers();
        $this->app->forgetInstance('session.store');
    }
}
