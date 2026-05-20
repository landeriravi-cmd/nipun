<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class MightyEnsurePassportClientCommand extends Command
{
    protected $signature = 'mighty:ensure-passport-client';

    protected $description = 'Ensure a Passport personal access client exists (matches web installer behavior)';

    public function handle(): int
    {
        try {
            if (! DB::getSchemaBuilder()->hasTable('oauth_clients')) {
                return self::SUCCESS;
            }
            if (DB::table('oauth_clients')->where('personal_access_client', true)->exists()) {
                return self::SUCCESS;
            }

            $clientId = (string) Str::uuid();
            $clientSecret = Str::random(40);
            DB::table('oauth_clients')->insert([
                'id' => $clientId,
                'user_id' => null,
                'name' => 'Personal Access Client',
                'secret' => $clientSecret,
                'provider' => null,
                'redirect' => 'http://localhost',
                'personal_access_client' => true,
                'password_client' => false,
                'revoked' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('oauth_personal_access_clients')->insert([
                'client_id' => $clientId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->info('Created Passport personal access client (installer-compatible).');
        } catch (Throwable $e) {
            $this->warn($e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
