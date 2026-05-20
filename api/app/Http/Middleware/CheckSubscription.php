<?php

namespace App\Http\Middleware;

use App\Traits\ResponseTrait;
use Closure;

class CheckSubscription
{
    use ResponseTrait;

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $institute = auth()->user()->institute ?? null;

        if (! $institute ) {
            return $this->responseError([], _lang('No active institute found for user.'), 403);
        }

        $subscription = $institute->activeSubscription();

        if (! $subscription) {
            return $this->responseError([], _lang('No active subscription found. Please subscribe to a plan to continue.'), 403);
        }

        // isActive() includes the 5-day grace period for NIPUN INDIA
        if (! $subscription->isActive()) {
            return $this->responseError([], _lang('Subscription fully expired and grace period ended. Access restricted.'), 403);
        }

        // Optional: Add a header if in grace period for frontend warning
        if ($subscription->isWithinGracePeriod()) {
            $request->attributes->set('is_grace_period', true);
        }

        $plan = $subscription->plan;

        // Enforce tiered limits (Basic/Pro/Enterprise)
        if ($institute->students()->count() >= $plan->student_limit) {
            return $this->responseError([], _lang('Student limit reached for your current ' . $plan->name . ' plan.'), 403);
        }

        if ($institute->branches()->count() >= $plan->branch_limit) {
            return $this->responseError([], _lang('Branch limit reached for your current ' . $plan->name . ' plan.'), 403);
        }

        return $next($request);
    }
}
