<?php

namespace Modules\Gateways\Http\Controllers\WEB;

use App\Traits\PaymentProcess;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Modules\Authentication\Models\User;
use Modules\Authentication\Services\SubscriptionService;
use App\Services\WalletService;
use Modules\Gateways\Models\PaymentRequest;

class CashfreeController extends Controller
{
    use PaymentProcess;

    private PaymentRequest $payment;
    private $user;
    private SubscriptionService $subscriptionService;
    private WalletService $walletService;

    public function __construct(
        PaymentRequest $payment, 
        User $user, 
        SubscriptionService $subscriptionService,
        WalletService $walletService
    ) {
        $this->payment = $payment;
        $this->user = $user;
        $this->subscriptionService = $subscriptionService;
        $this->walletService = $walletService;
    }

    public function index(Request $request): View|Factory|JsonResponse|Application
    {
        $validator = Validator::make($request->all(), [
            'payment_id' => 'required|uuid',
        ]);

        if ($validator->fails()) {
            return response()->json($this->responseFormatter(GATEWAYS_DEFAULT_400, null, $this->errorProcessor($validator)), 400);
        }

        $data = $this->payment::where(['id' => $request['payment_id']])->where(['is_paid' => 0])->first();
        if (!isset($data)) {
            return response()->json($this->responseFormatter(GATEWAYS_DEFAULT_204), 200);
        }

        $config = $this->paymentConfig('cash_free', PAYMENT_CONFIG, $data);
        $cashf = $config->value;

        if (!$cashf) {
            return response()->json(['error' => 'Cashfree configuration not found'], 404);
        }

        // Create Order in Cashfree
        $response = Http::withHeaders([
            'x-client-id' => $cashf['app_id'],
            'x-client-secret' => $cashf['secret_key'],
            'x-api-version' => '2023-08-01',
        ])->post($cashf['base_url'] . '/orders', [
            'order_id' => 'ORDER_' . $data->id,
            'order_amount' => $data->payment_amount,
            'order_currency' => $data->currency_code ?? 'INR',
            'customer_details' => [
                'customer_id' => 'CUST_' . ($data->payer_id ?? 'GUEST'),
                'customer_email' => $data->payer_email ?? 'guest@nipunindia.com',
                'customer_phone' => $data->payer_phone ?? '9999999999',
            ],
            'order_meta' => [
                'return_url' => route('payment.cashfree.callback') . '?payment_id=' . $data->id,
                'notify_url' => route('payment.cashfree.callback') . '?payment_id=' . $data->id,
            ],
        ]);

        if ($response->successful()) {
            $order = $response->json();
            $payment_url = $order['payment_link'];
            return view('payment.cashfree', compact('data', 'payment_url'));
        }

        return response()->json(['error' => 'Failed to create Cashfree order', 'details' => $response->json()], 500);
    }

    public function callback(Request $request): JsonResponse|Redirector|RedirectResponse|Application
    {
        $payment_id = $request->query('payment_id');
        $payment_data = $this->payment::findOrFail($payment_id);

        $config = $this->paymentConfig('cash_free', PAYMENT_CONFIG, $payment_data);
        $cashf = $config->value;

        // Verify Order Status from Cashfree API
        $response = Http::withHeaders([
            'x-client-id' => $cashf['app_id'],
            'x-client-secret' => $cashf['secret_key'],
            'x-api-version' => '2023-08-01',
        ])->get($cashf['base_url'] . '/orders/ORDER_' . $payment_id);

        if ($response->successful()) {
            $order = $response->json();
            if ($order['order_status'] === 'PAID') {
                $payment_data->payment_method = 'cashfree';
                $payment_data->is_paid = 1;
                $payment_data->transaction_id = $order['cf_order_id'] ?? 'CF_' . time();
                $payment_data->save();

                // Handle Subscription specifically
                if ($payment_data->payment_type == 'subscription_payment') {
                    $this->subscriptionService->processSubscription(
                        $payment_data->institute_id,
                        (int) $payment_data->plan_id,
                        $payment_data->payment_amount,
                        'cashfree',
                        $payment_data->transaction_id,
                        $payment_data->notes
                    );
                }

                // Handle Wallet Recharge specifically
                if ($payment_data->payment_type == 'wallet_recharge') {
                    $this->walletService->credit(
                        $payment_data->institute_id,
                        $payment_data->payment_amount,
                        $payment_data->transaction_id,
                        $payment_data->notes ?? 'Wallet Recharge via Cashfree'
                    );
                }

                if (isset($payment_data) && function_exists($payment_data->success_hook)) {
                    call_user_func($payment_data->success_hook, $payment_data);
                }

                return $this->paymentResponse($payment_data, 'success');
            }
        }

        return $this->paymentResponse($payment_data, 'fail');
    }
}
