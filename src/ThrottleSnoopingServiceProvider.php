<?php

namespace Ditscheri\ThrottleSnooping;

use Ditscheri\ThrottleSnooping\Http\Middleware\ThrottleSnoopingMiddleware;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Session\Middleware\StartSession;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class ThrottleSnoopingServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        /*
         * This class is a Package Service Provider
         *
         * More info: https://github.com/spatie/laravel-package-tools
         */
        $package
            ->name('laravel-throttle-snooping')
            ->hasConfigFile();
    }

    public function packageBooted(): void
    {
        $kernel = $this->app->make(Kernel::class);

        foreach (config('throttle-snooping.middleware', []) as $middlewareGroup) {
            $kernel->prependMiddlewareToGroup($middlewareGroup, ThrottleSnoopingMiddleware::class);
        }

        // Run after the session has been started (but before the auth middleware), so that
        // the throttle key resolves to the same user before and after the request is handled.
        $kernel->addToMiddlewarePriorityAfter(StartSession::class, ThrottleSnoopingMiddleware::class);
    }
}
