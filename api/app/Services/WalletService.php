<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Authentication\Models\Institute;
use Modules\Authentication\Models\User;

class WalletService
{
    /**
     * Deduct admission fee from institute wallet.
     * Includes fraud prevention and center-specific pricing.
     */
    public function deductForAdmission(int $instituteId, int $studentId): void
    {
        DB::transaction(function () use ($instituteId, $studentId) {
            // 1. Get Wallet or Create it
            $wallet = DB::table('wallets')->where('institute_id', $instituteId)->lockForUpdate()->first();
            if (!$wallet) {
                $walletId = DB::table('wallets')->insertGetId([
                    'institute_id' => $instituteId,
                    'balance' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $wallet = DB::table('wallets')->where('id', $walletId)->first();
            }

            // 2. Fraud Prevention: Check if already deducted for this student (debit type)
            $exists = DB::table('wallet_transactions')
                ->where('wallet_id', $wallet->id)
                ->where('student_id', $studentId)
                ->where('type', 'debit')
                ->exists();
            
            if ($exists) {
                return; // Silence if already deducted (prevent double charge)
            }

            // 3. Get Pricing from Center Settings
            $perStudentFeeSetting = get_option('per_student_fee');
            $perStudentFee = ($perStudentFeeSetting !== '') ? (float) $perStudentFeeSetting : 50.0;
            
            $negativeLimitSetting = get_option('wallet_negative_limit');
            $negativeLimit = ($negativeLimitSetting !== '') ? (float) $negativeLimitSetting : -500.0;

            // 4. Check against Negative Limit
            if (($wallet->balance - $perStudentFee) < $negativeLimit) {
                throw new Exception("Insufficient wallet balance. Negative limit reached ($negativeLimit). Please recharge to continue admissions.");
            }

            // 5. Deduct and Log
            DB::table('wallets')->where('id', $wallet->id)->update([
                'balance' => $wallet->balance - $perStudentFee,
                'updated_at' => now(),
            ]);

            DB::table('wallet_transactions')->insert([
                'wallet_id' => $wallet->id,
                'student_id' => $studentId,
                'amount' => $perStudentFee,
                'type' => 'debit',
                'reference_id' => 'ADM-' . $studentId . '-' . Str::random(6),
                'notes' => 'Admission fee deduction for student ID: ' . $studentId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    /**
     * Credit the wallet (Recharge)
     */
    public function credit(int $instituteId, float $amount, string $referenceId, ?string $notes = null): void
    {
        DB::transaction(function () use ($instituteId, $amount, $referenceId, $notes) {
            $wallet = DB::table('wallets')->where('institute_id', $instituteId)->lockForUpdate()->first();
            if (!$wallet) {
                $walletId = DB::table('wallets')->insertGetId([
                    'institute_id' => $instituteId,
                    'balance' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $wallet = DB::table('wallets')->where('id', $walletId)->first();
            }

            DB::table('wallets')->where('id', $wallet->id)->update([
                'balance' => $wallet->balance + $amount,
                'updated_at' => now(),
            ]);

            DB::table('wallet_transactions')->insert([
                'wallet_id' => $wallet->id,
                'amount' => $amount,
                'type' => 'credit',
                'reference_id' => $referenceId,
                'notes' => $notes ?? 'Wallet Recharge',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    /**
     * Deduct daily SaaS charge for all students in an institute.
     */
    public function deductDailySaaSCharge(int $instituteId, float $totalAmount, int $studentCount): void
    {
        DB::transaction(function () use ($instituteId, $totalAmount, $studentCount) {
            $wallet = DB::table('wallets')->where('institute_id', $instituteId)->lockForUpdate()->first();
            
            if (!$wallet) {
                $walletId = DB::table('wallets')->insertGetId([
                    'institute_id' => $instituteId,
                    'balance' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $wallet = DB::table('wallets')->where('id', $walletId)->first();
            }

            $negativeLimitSetting = get_option('wallet_negative_limit');
            $negativeLimit = ($negativeLimitSetting !== '') ? (float) $negativeLimitSetting : -500.0;

            if (($wallet->balance - $totalAmount) < $negativeLimit) {
                 // Log warning but we still deduct if they are active, or we could suspend the institute here in future.
            }

            DB::table('wallets')->where('id', $wallet->id)->update([
                'balance' => $wallet->balance - $totalAmount,
                'updated_at' => now(),
            ]);

            DB::table('wallet_transactions')->insert([
                'wallet_id' => $wallet->id,
                'amount' => $totalAmount,
                'type' => 'debit',
                'reference_id' => 'SAAS-' . now()->format('Ymd') . '-' . Str::random(4),
                'notes' => "Daily SaaS fee for $studentCount students",
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }
}
