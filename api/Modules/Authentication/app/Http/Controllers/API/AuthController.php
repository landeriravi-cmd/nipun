<?php

namespace Modules\Authentication\Http\Controllers\API;

use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\TenantManager;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Modules\Authentication\Http\Requests\Auth\RegisterRequest;
use Modules\Authentication\Http\Requests\ProfileUpdateRequest;
use Modules\Authentication\Models\User;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    public function user(Request $request): JsonResponse
    {
        try {
            $user = User::where('id', Auth::id())->first();

            if ($user) {
                $permissions = $user->role?->permissions->pluck('name')->toArray() ?? []; // Convert permissions to an array

                $user = [
                    'id' => $user->id,
                    'institute_id' => $user->institute_id,
                    'branch_id' => $user->branch_id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'image' => asset('uploads/images/'.$user->image),
                    'role' => $user->role?->name ?? 'no-role-assign',
                    'user_type' => $user->user_type,
                    'status' => $user->status,
                    'institute_info' => $user->institute,
                    'permissions' => $permissions,
                    'email_verified_at' => $user->email_verified_at,
                    'created_at' => $user->created_at,
                    'deleted_at' => $user->deleted_at,
                ];

                return $this->responseSuccess($user, 'Profile fetched successfully.');
            } else {
                return $this->responseError([], 'Profile not found.');
            }
        } catch (Exception $e) {
            return $this->responseError([], 'An error occurred while fetching the profile.');
        }
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->email)->first();

        if (! $user) {
            return $this->responseError([], 'No account found for this email address.', Response::HTTP_UNAUTHORIZED);
        }

        if (! Hash::check($request->password, $user->password)) {
            return $this->responseError([], 'The password you entered is incorrect.', Response::HTTP_UNAUTHORIZED);
        }

        $tenantId = TenantManager::getTenantId();
        $requestedCenterId = $this->parseRequestedCenterId($request);

        if ($request->filled('institute_id') && $request->filled('center_id')
            && (int) $request->input('institute_id') !== (int) $request->input('center_id')) {
            Log::info('api.login.denied', [
                'reason' => 'institute_center_ids_conflict',
                'email' => $request->email,
                'client_ip' => $request->ip(),
            ]);

            return $this->responseError([], 'institute_id and center_id must match when both are sent.', Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($tenantId !== null && $requestedCenterId !== null && (int) $tenantId !== (int) $requestedCenterId) {
            Log::info('api.login.denied', [
                'reason' => 'tenant_body_conflict',
                'tenant_id' => $tenantId,
                'requested_center_id' => $requestedCenterId,
                'email' => $request->email,
                'client_ip' => $request->ip(),
            ]);

            return $this->responseError([], 'Center context does not match this request.', Response::HTTP_CONFLICT);
        }

        $effectiveCenterId = $tenantId ?? $requestedCenterId;

        if ($effectiveCenterId !== null && (int) $user->institute_id !== (int) $effectiveCenterId) {
            Log::info('api.login.denied', [
                'reason' => 'institute_mismatch',
                'tenant_id' => $tenantId,
                'requested_center_id' => $requestedCenterId,
                'user_institute_id' => $user->institute_id,
                'email' => $request->email,
                'client_ip' => $request->ip(),
            ]);

            return $this->responseError([], 'This institute does not match your account.', Response::HTTP_FORBIDDEN);
        }

        // Main platform (no tenant and no explicit center in body): System Admin always; others only with local relax + allowlist.
        if ($tenantId === null && $requestedCenterId === null) {
            if (UserType::isSystemAdmin($user->user_type)) {
                // allowed
            } elseif ($this->mayRelaxMainPlatformLogin($request)
                && UserType::allowedForLocalRelaxedMainPlatform($user->user_type)) {
                // local dev: Admin / Staff / Teacher
            } else {
                Log::info('api.login.denied', [
                    'reason' => 'main_platform_non_admin',
                    'app_env' => config('app.env'),
                    'auth_relax' => config('app.auth_relax_center_login_for_local'),
                    'client_ip' => $request->ip(),
                    'user_type' => $user->user_type,
                    'email' => $request->email,
                ]);

                return $this->responseError([], 'Unauthorized! Please log in via your center\'s unique URL.', Response::HTTP_FORBIDDEN);
            }
        }

        $accessToken = $user->createToken('app')->accessToken;

        return $this->responseSuccess([
            'user' => $user,
            'access_token' => $accessToken,
            'token' => $accessToken,
            'role' => $user->user_type,
        ]);
    }

    /**
     * Explicit center from JSON when not using a center subdomain.
     */
    private function parseRequestedCenterId(Request $request): ?int
    {
        $raw = $request->input('institute_id', $request->input('center_id'));
        if ($raw === null || $raw === '') {
            return null;
        }

        $id = (int) $raw;
        if ($id < 1) {
            return null;
        }

        return $id;
    }

    /**
     * Relaxed main-platform login (non–system-admin allowed with no center context).
     * Allowed ONLY when APP_ENV is `local` AND auth_relax_center_login_for_local is true.
     * Never uses spoofable Host / X-Domain headers. Optional: require loopback IP (see config).
     */
    private function mayRelaxMainPlatformLogin(Request $request): bool
    {
        if (! (bool) config('app.auth_relax_center_login_for_local', false)) {
            return false;
        }

        if (! app()->environment('local')) {
            return false;
        }

        if ((bool) config('app.auth_relax_require_loopback', false)) {
            return $this->clientIpIsLoopback($request);
        }

        return true;
    }

    private function clientIpIsLoopback(Request $request): bool
    {
        $ip = $request->ip();

        return in_array($ip, ['127.0.0.1', '::1'], true);
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        User::create([
            'name' => $request->name,
            'username' => Str::slug($request->name),
            'email' => $request->email,
            'phone' => $request->phone,
            'email_verified_at' => Carbon::now(),
            'password' => Hash::make($request->password),

        ]);

        return $this->responseSuccess([], 'Registration Successfully Done.');
    }

    public function profileUpdate(ProfileUpdateRequest $request): JsonResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return $this->responseSuccess([], 'Profile Update Successfully Done.');
    }

    public function changePassword(Request $request): JsonResponse
    {
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed'],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return $this->responseSuccess([], 'Password Changes Successfully Done.');
    }

    public function logout(Request $request)
    {
        try {
            $result = $request->user()->token()->revoke();
            if ($result) {
                return $this->responseSuccess([], 'Logout Success');
            }
        } catch (Exception $e) {
            return $this->responseError([], 'Logout Failed');
        }
    }
}
