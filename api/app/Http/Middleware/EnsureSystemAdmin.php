<?php

namespace App\Http\Middleware;

use App\Enums\UserType;
use App\Traits\ResponseTrait;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSystemAdmin
{
    use ResponseTrait;

    /**
     * Platform operators only (main SaaS dashboard), after Passport auth.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! UserType::isSystemAdmin($user->user_type)) {
            return $this->responseError([], _lang('You are not authorized to access this feature!'), 403);
        }

        return $next($request);
    }
}
