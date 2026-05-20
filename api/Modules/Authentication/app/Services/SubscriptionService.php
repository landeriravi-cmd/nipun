<?php

namespace Modules\Authentication\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Authentication\Models\Plan;
use Modules\Authentication\Models\Subscription;
use Modules\Authentication\Models\SubscriptionItem;

class SubscriptionService
{
    /**
     * Update or create a subscription for an institute based on a plan.
     */
    public function processSubscription(int $instituteId, int $planId, float $amount, string $paymentMethod, string $transactionId, ?string $notes = null): Subscription
    {
        return DB::transaction(function () use ($instituteId, $planId, $amount, $paymentMethod, $transactionId, $notes) {
            $plan = Plan::findOrFail($planId);
            $startDate = Carbon::now();
            $endDate = $startDate->copy()->addDays($plan->duration_days);

            // Fetch or create subscription for the institute
            $subscription = Subscription::where('institute_id', $instituteId)->first();
            
            $invoiceData = [
                'invoice_no' => 'INV-' . strtoupper(Str::random(6)),
                'issued_at' => now()->toDateString(),
                'notes' => $notes ?? 'Subscription Renewal/Upgrade',
                'amount' => $amount,
                'transaction_id' => $transactionId,
            ];

            if ($subscription) {
                $subscription->update([
                    'plan_id' => $plan->id,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'status' => 'active',
                    'invoice_details' => $invoiceData,
                ]);
            } else {
                $subscription = Subscription::create([
                    'institute_id' => $instituteId,
                    'plan_id' => $plan->id,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'status' => 'active',
                    'invoice_details' => $invoiceData,
                ]);
            }

            // Create subscription payment record
            SubscriptionItem::create([
                'subscription_id' => $subscription->id,
                'reference_no' => $transactionId,
                'amount_paid' => $amount,
                'payment_method' => $paymentMethod,
            ]);

            return $subscription;
        });
    }
}
