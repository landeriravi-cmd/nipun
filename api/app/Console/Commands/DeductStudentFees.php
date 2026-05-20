<?php

namespace App\Console\Commands;

use App\Services\WalletService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Modules\Authentication\Models\Institute;

class DeductStudentFees extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'saas:deduct-fees';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Deduct daily SaaS fees from institute wallets based on active student count';

    /**
     * Execute the console command.
     */
    public function handle(WalletService $walletService)
    {
        $this->info('Starting SaaS fee deduction process...');

        // Get default fee from global settings (per day)
        // Pricing vision: ₹30-50 per student/month => ~₹1-1.6 per student/day
        $perStudentDailyFee = (float) get_option('saas_daily_fee_per_student');
        if ($perStudentDailyFee <= 0) {
            $perStudentDailyFee = 1.0; // Default fallback to ₹1/day
        }

        // Iterate through all active institutes
        Institute::where('status', 1)->chunk(100, function ($institutes) use ($walletService, $perStudentDailyFee) {
            foreach ($institutes as $institute) {
                // Count active students in this institute
                $studentCount = DB::table('students')
                    ->where('institute_id', $institute->id)
                    ->where('status', 1)
                    ->whereNull('deleted_at')
                    ->count();

                if ($studentCount > 0) {
                    $totalDeduction = $studentCount * $perStudentDailyFee;
                    
                    try {
                        $walletService->deductDailySaaSCharge($institute->id, $totalDeduction, $studentCount);
                        $this->line("Deducted ₹{$totalDeduction} from Institute: {$institute->name} ($studentCount students)");
                    } catch (\Exception $e) {
                        $this->error("Failed to deduct for Institute {$institute->id}: " . $e->getMessage());
                    }
                }
            }
        });

        $this->info('SaaS fee deduction process completed.');
    }
}
