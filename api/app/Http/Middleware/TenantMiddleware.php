<?php

namespace App\Http\Middleware;

use App\Services\TenantManager;
use Closure;
use Illuminate\Http\Request;
use Modules\Authentication\Models\Institute;
use Symfony\Component\HttpFoundation\Response;

class TenantMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('install*')) {
            return $next($request);
        }

        // 1. Detect Domain from Header (Preferred for Flutter) or Hostname
        $domain = $request->header('X-Domain') ?? $request->getHost();

        // Local dev / emulators: no SaaS tenant — avoids "Institute not found" on API/mobile
        $localHosts = ['localhost', '127.0.0.1', '0.0.0.0', '10.0.2.2', '[::1]'];
        if (in_array($domain, $localHosts, true)) {
            return $next($request);
        }

        // 2. Identify the Search Term (Standardize Localhost)
        $searchTerm = in_array($domain, ['localhost', '127.0.0.1', '0.0.0.0']) ? 'localhost' : $domain;

        // If it was a subdomain (like institute1.mighty.com), extract it
        if (!str_contains($searchTerm, 'localhost')) {
             $segments = explode('.', $searchTerm);
             $searchTerm = $segments[0]; 
        }

        // Skip detection for central dashboard or specific domains
        if (in_array($searchTerm, ['www', 'lms', 'admin'])) {
            return $next($request);
        }

        // 3. Lookup Institute
        $institute = Institute::where('domain', $searchTerm)
            ->where('status', true)
            ->first();

        if (! $institute) {
            // LAN / device testing (e.g. http://192.168.x.x:8000) with APP_ENV=local
            if (app()->environment('local')) {
                return $next($request);
            }

            return response()->json([
                'status' => false,
                'message' => 'Institute (Center) not found or inactive.',
                'data' => null,
                'errors' => null,
            ], 404);
        }

        // 4. Set Tenant Context
        TenantManager::setTenant($institute);

        return $next($request);
    }
}
