<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;
use Modules\Elearning\Models\Lesson;
use Modules\QuestionBank\Models\Quiz;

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
        RateLimiter::for('health', function (Request $request) {
            $perMinute = max(1, (int) config('app.health_rate_limit_per_minute', 60));
            // Uses client IP; behind NGINX/Cloudflare configure TrustProxies so $request->ip() is correct.
            $clientKey = sha1($request->ip());

            return Limit::perMinute($perMinute)->by($clientKey);
        });

        Relation::morphMap([
            'lesson' => Lesson::class,
            // 'quiz' => Quiz::class,
            // 'assignment' => Assignment::class,
            // 'pdf' => Pdf::class,
            // 'offline' => Offline::class,
        ]);

        Passport::personalAccessTokensExpireIn(now()->addMonths(1));

        // Ensure database is configured before running queries (skip during web install — DB may not exist yet → 1049).
        try {
            if ($this->shouldProbeDatabaseConnection()) {
                if (DB::connection()->getPdo()) {
                    // Register factory namespace for the modular structure
                    Factory::guessFactoryNamesUsing(function (string $modelName) {
                        return 'Modules\\Authentication\\Database\\Factories\\'.class_basename($modelName).'Factory';
                    });
                }
            }
        } catch (\Exception $e) {
            // Prevent crash when DB is not set up or schema missing
        }

        Schema::defaultStringLength(191);
    }

    /**
     * Avoid probing the default DB connection on /install/* when the schema may not exist (SQLSTATE 1049).
     */
    private function shouldProbeDatabaseConnection(): bool
    {
        if ($this->app->runningInConsole()) {
            return true;
        }
        if (! $this->app->bound('request')) {
            return true;
        }

        return ! $this->app->make('request')->is('install*');
    }
}
