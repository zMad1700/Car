<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $email = strtolower((string) $request->input('email', ''));

            return Limit::perMinute(5)
                ->by($email . '|' . $request->ip())
                ->response(function (Request $request, array $headers) {
                    return response()->json([
                        'message' => 'Too many login attempts. Please wait a minute before trying again.',
                    ], 429, $headers);
                });
        });

        RateLimiter::for('booking-submit', function (Request $request) {
            return Limit::perMinute(10)
                ->by((string) $request->ip())
                ->response(function (Request $request, array $headers) {
                    return response()->json([
                        'message' => 'Too many booking requests. Please wait a minute before trying again.',
                    ], 429, $headers);
                });
        });

        RateLimiter::for('public-lookup', function (Request $request) {
            return Limit::perMinute(20)
                ->by((string) $request->ip())
                ->response(function (Request $request, array $headers) {
                    return response()->json([
                        'message' => 'Too many lookup requests. Please wait a moment before trying again.',
                    ], 429, $headers);
                });
        });

        RateLimiter::for('password-change', function (Request $request) {
            return Limit::perMinute(5)
                ->by(($request->user()?->id ?? 'guest') . '|' . $request->ip())
                ->response(function (Request $request, array $headers) {
                    return response()->json([
                        'message' => 'Too many password update attempts. Please wait a minute.',
                    ], 429, $headers);
                });
        });
    }
}
