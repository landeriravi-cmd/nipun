<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Public API metadata and health endpoints (consistent JSON envelope).
 *
 * Health is extensible: add checks in check* methods; keep the services map stable for monitors.
 */
class ApiStatusController extends Controller
{
    private const HEALTH_CACHE_KEY = 'api.health.snapshot.v1';

    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => config('app.name').' API',
            'data' => [
                'version' => (string) config('app.version', '1.0.0'),
                'meta' => $this->publicMeta($request),
            ],
            'errors' => null,
        ]);
    }

    public function health(Request $request): JsonResponse
    {
        $ttl = max(0, (int) config('app.health_snapshot_ttl_seconds', 5));

        try {
            $snapshot = $ttl > 0
                ? Cache::remember(self::HEALTH_CACHE_KEY, $ttl, fn () => $this->buildHealthBodyWithoutVolatileMeta())
                : $this->buildHealthBodyWithoutVolatileMeta();
        } catch (\Throwable) {
            $snapshot = $this->buildHealthBodyWithoutVolatileMeta();
        }

        $snapshot['data']['meta'] = array_merge(
            $snapshot['data']['meta'] ?? [],
            $this->volatileMeta($request),
        );

        $http = ($snapshot['status'] ?? false) ? Response::HTTP_OK : Response::HTTP_SERVICE_UNAVAILABLE;

        return response()->json($snapshot, $http);
    }

    /**
     * Cached fragment: stable per snapshot TTL (no request_id / fresh timestamp).
     *
     * @return array{status: bool, message: string, data: array, errors: null}
     */
    private function buildHealthBodyWithoutVolatileMeta(): array
    {
        $database = $this->checkDatabase();
        $cache = $this->checkCacheService();
        $queue = $this->queueServicePlaceholder();

        $dbUp = ($database['status'] ?? 'down') === 'up';
        $cacheUp = ($cache['status'] ?? 'down') === 'up';
        $degraded = $dbUp && ! $cacheUp;

        $healthy = $dbUp;

        return [
            'status' => $healthy,
            'message' => $healthy ? ($degraded ? 'Degraded' : 'OK') : 'Service unhealthy',
            'data' => [
                'services' => [
                    'database' => $database,
                    'cache' => $cache,
                    'queue' => $queue,
                ],
                'meta' => [
                    'app' => (string) config('app.name'),
                    'environment' => (string) config('app.env'),
                    'degraded' => $degraded && $healthy,
                ],
            ],
            'errors' => null,
        ];
    }

    /**
     * @return array{app: string, environment: string, timestamp: string, request_id: string}
     */
    private function publicMeta(Request $request): array
    {
        return array_merge(
            [
                'app' => (string) config('app.name'),
                'environment' => (string) config('app.env'),
            ],
            $this->volatileMeta($request),
        );
    }

    /**
     * @return array{timestamp: string, request_id: string}
     */
    private function volatileMeta(Request $request): array
    {
        return [
            'timestamp' => now()->toIso8601String(),
            'request_id' => (string) Str::uuid(),
        ];
    }

    /**
     * Primary datastore probe. Top-level "status" reflects this.
     *
     * @return array{status: string, db_latency_ms?: float, error?: string}
     */
    private function checkDatabase(): array
    {
        try {
            $started = microtime(true);
            DB::selectOne('SELECT 1 as `health_check`');
            $dbLatencyMs = round((microtime(true) - $started) * 1000, 2);

            return [
                'status' => 'up',
                'db_latency_ms' => $dbLatencyMs,
            ];
        } catch (\Throwable $e) {
            return [
                'status' => 'down',
                'error' => config('app.debug') ? $e->getMessage() : 'Database unavailable.',
            ];
        }
    }

    /**
     * Application cache store (Redis, file, etc.). Does not measure full HTTP latency.
     *
     * @return array{status: string, cache_latency_ms?: float, error?: string}
     */
    private function checkCacheService(): array
    {
        try {
            $key = '__health_probe_'.Str::uuid()->toString();
            $started = microtime(true);
            Cache::put($key, 1, 10);
            $value = Cache::get($key);
            Cache::forget($key);
            $cacheLatencyMs = round((microtime(true) - $started) * 1000, 2);

            if ($value !== 1) {
                return [
                    'status' => 'down',
                    'error' => 'Cache read/write mismatch.',
                ];
            }

            return [
                'status' => 'up',
                'cache_latency_ms' => $cacheLatencyMs,
            ];
        } catch (\Throwable $e) {
            return [
                'status' => 'down',
                'error' => config('app.debug') ? $e->getMessage() : 'Cache unavailable.',
            ];
        }
    }

    /**
     * Placeholder for queue worker / broker checks (Redis, SQS, etc.).
     *
     * @return array{status: string, message?: string}
     */
    private function queueServicePlaceholder(): array
    {
        return [
            'status' => 'not_checked',
            'message' => 'Add a real probe when you rely on queues for critical paths.',
        ];
    }
}
