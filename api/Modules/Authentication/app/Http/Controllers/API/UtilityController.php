<?php

namespace Modules\Authentication\Http\Controllers\API;

use App\Helpers\DomainHelper;
use App\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Modules\Academic\Models\Student;

use Modules\SystemConfiguration\Models\Setting;
use App\Services\TenantManager;

class UtilityController extends Controller
{
    public function linkStorage(): JsonResponse
    {
        $publicStorage = public_path('storage');
        $target = storage_path('app/public');

        try {
            if (! File::exists($publicStorage)) {
                File::link($target, $publicStorage);

                return $this->responseSuccess([], 'Storage link created.');
            }

            return $this->responseSuccess([], 'Storage link already exists.');
        } catch (Exception $e) {
            return $this->responseError([], $e->getMessage(), 500);
        }
    }

    public function unlinkStorage(): JsonResponse
    {
        $publicStorage = public_path('storage');

        try {
            if (is_link($publicStorage)) {
                unlink($publicStorage);
            } elseif (is_dir($publicStorage)) {
                if (! File::deleteDirectory($publicStorage)) {
                    if (PHP_OS_FAMILY !== 'Windows') {
                        exec('rm -rf '.escapeshellarg($publicStorage));
                    }
                }
            }

            return $this->responseSuccess([], 'The storage link or directory has been removed.');
        } catch (Exception $e) {
            return $this->responseError([], 'Failed: '.$e->getMessage(), 500);
        }
    }

    public function clearAllCache(): JsonResponse
    {
        try {
            Artisan::call('config:clear');
            Artisan::call('cache:clear');
            Artisan::call('route:clear');
            Artisan::call('view:clear');

            return $this->responseSuccess([], 'All caches cleared.');
        } catch (Exception $e) {
            return $this->responseError([], $e->getMessage(), 500);
        }
    }

    public function allStudentsGet(Request $request): JsonResponse
    {
        $tenantId = TenantManager::getTenantId();
        $user = auth()->user();

        $query = Student::query()->select('user_id', 'first_name', 'last_name');

        if ($tenantId) {
            if ($user && $user->branch_id) {
                $query->where('branch_id', $user->branch_id);
            }
        } elseif ($user && $user->institute_id) {
            $query->where('institute_id', $user->institute_id);
            if ($user->branch_id) {
                $query->where('branch_id', $user->branch_id);
            }
        } else {
            return $this->responseError([], _lang('Institute context required.'), 403);
        }

        return $this->responseSuccess(
            $query->get(),
            _lang('Students has been fetched successfully.')
        );
    }

    public function domainCheck(Request $request): JsonResponse
    {
        $domain = $request->query('domain');
        $info = DomainHelper::getDomainInfo($domain);

        // Add expiration warning
        $warning = DomainHelper::expirationWarning($info['expiration'] ?? null);
        $info['expiration_warning'] = $warning;

        return $this->responseSuccess($info, 'Domain checked.');
    }

    public function initialData(Request $request): JsonResponse
    {
        $instituteId = TenantManager::getTenantId();

        if (! $instituteId) {
            return $this->responseError([], 'Institute context not found.', 404);
        }

        // Fetch settings for the current institute context
        $settings = Setting::where('institute_id', $instituteId)
            ->whereIn('name', [
                'school_name', 'site_title', 'logo',
                'primary_color', 'secondary_color', 'primary_container_color',
                'dark_primary_color', 'dark_secondary_color', 'dark_container_color',
                'text_color', 'dark_text_color',
                'sidebar_selected_bg_color', 'sidebar_selected_text_color',
                'currency_symbol', 'timezone', 'academic_year',
            ])
            ->pluck('value', 'name');

        return $this->responseSuccess([
            'institute_id' => $instituteId,
            'settings' => $settings,
            'app_name' => config('app.name'),
            'app_version' => '1.0.0-SaaS',
        ], 'Initial data loaded.');
    }
}
