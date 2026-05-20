<?php

namespace App\Console\Commands;

use App\Support\MysqlDatabaseBootstrap;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Nwidart\Modules\Facades\Module;
use Symfony\Component\Process\Process;
use Throwable;

class MightySetupCommand extends Command
{
    protected $signature = 'mighty:setup
                            {--fresh : Run migrate:fresh (wipes all data)}
                            {--sqlite-env : Write SQLite DB settings into .env and use a new PHP process for DB steps}
                            {--mysql-env : Write local MySQL defaults (127.0.0.1:3306, root, empty password, mighty_school) and use a new PHP process}';

    protected $description = 'Automated setup: database, migrations, seeds, Passport keys/client, storage link, mark installed (no web installer)';

    public function handle(): int
    {
        $sqlite = $this->option('sqlite-env');
        $mysql = $this->option('mysql-env');

        if ($sqlite && $mysql) {
            $this->error('Use only one of --sqlite-env or --mysql-env.');

            return self::FAILURE;
        }

        if ($sqlite) {
            if (! $this->applySqliteEnv()) {
                return self::FAILURE;
            }
            $this->ensureSqliteFileFromEnvFile();
            $this->runDatabaseSetupViaSubprocess();
        } elseif ($mysql) {
            if (! $this->applyMysqlEnv()) {
                return self::FAILURE;
            }
            $this->runDatabaseSetupViaSubprocess();
        } else {
            $this->ensureSqliteDatabaseFile();
            $this->runDatabaseSetupInProcess();
        }

        $this->finalizeInstallArtifacts();

        $this->newLine();
        $this->info('Done. Default connection: '.config('database.default'));
        if (config('database.default') === 'sqlite') {
            $this->line('SQLite file: '.config('database.connections.sqlite.database'));
        }

        return self::SUCCESS;
    }

    private function applySqliteEnv(): bool
    {
        $path = base_path('.env');
        if (! File::exists($path)) {
            $this->error('.env not found. Copy .env.example to .env first.');

            return false;
        }

        $content = File::get($path);
        $pairs = [
            'DB_CONNECTION' => 'sqlite',
            'DB_DATABASE' => 'database/database.sqlite',
        ];

        foreach ($pairs as $key => $value) {
            if (preg_match('/^'.$key.'=/m', $content)) {
                $content = preg_replace('/^'.$key.'=.*/m', $key.'='.$value, $content);
            } else {
                $content .= "\n".$key.'='.$value;
            }
        }

        File::put($path, $content);
        $this->info('Set DB_CONNECTION=sqlite and DB_DATABASE=database/database.sqlite in .env');

        return true;
    }

    /**
     * Typical local stack (XAMPP/WAMP/MariaDB): create database `mighty_school` in MySQL before running.
     */
    private function applyMysqlEnv(): bool
    {
        $path = base_path('.env');
        if (! File::exists($path)) {
            $this->error('.env not found. Copy .env.example to .env first.');

            return false;
        }

        $content = File::get($path);
        $pairs = [
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => '127.0.0.1',
            'DB_PORT' => '3306',
            'DB_DATABASE' => 'mighty_school',
            'DB_USERNAME' => 'root',
            'DB_PASSWORD' => '',
        ];

        foreach ($pairs as $key => $value) {
            if (preg_match('/^#?\s*'.preg_quote($key, '/').'.*/m', $content)) {
                $content = preg_replace('/^#?\s*'.preg_quote($key, '/').'.*/m', $key.'='.$value, $content);
            } else {
                $content .= "\n".$key.'='.$value;
            }
        }

        File::put($path, $content);

        try {
            $envHost = $this->readEnvLine($path, 'DB_HOST') ?? '127.0.0.1';
            $usedHost = MysqlDatabaseBootstrap::createDatabaseIfNotExists(
                $envHost,
                (int) ($this->readEnvLine($path, 'DB_PORT') ?? '3306'),
                $this->readEnvLine($path, 'DB_USERNAME') ?? 'root',
                $this->readEnvLine($path, 'DB_PASSWORD') ?? '',
                $this->readEnvLine($path, 'DB_DATABASE') ?? 'mighty_school',
            );
            if ($usedHost !== $envHost) {
                $content = File::get($path);
                $content = preg_replace('/^#?\s*DB_HOST=.*/m', 'DB_HOST='.$usedHost, $content);
                File::put($path, $content);
                $this->info('Adjusted DB_HOST='.$usedHost.' (MySQL accepted this host for your user).');
            }
            $this->info('Database created if it was missing (CREATE DATABASE IF NOT EXISTS).');
        } catch (Throwable $e) {
            $this->warn('Could not auto-create database: '.$e->getMessage());
        }

        $this->info('Set MySQL in .env: 127.0.0.1:3306, DB=mighty_school, user=root (adjust DB_PASSWORD in .env if needed).');

        return true;
    }

    private function ensureSqliteFileFromEnvFile(): void
    {
        $path = base_path('.env');
        $db = $this->readEnvLine($path, 'DB_DATABASE') ?? 'database/database.sqlite';
        $conn = $this->readEnvLine($path, 'DB_CONNECTION') ?? 'sqlite';
        if ($conn !== 'sqlite') {
            return;
        }

        $full = $this->resolveDatabasePath($db);
        $dir = dirname($full);
        if (! File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true);
        }
        if (! File::exists($full)) {
            File::put($full, '');
            $this->info('Created SQLite file: '.$full);
        }
    }

    private function readEnvLine(string $envPath, string $key): ?string
    {
        if (! File::exists($envPath)) {
            return null;
        }
        $content = File::get($envPath);
        if (! preg_match('/^'.preg_quote($key, '/').'=(.*)$/m', $content, $m)) {
            return null;
        }

        return trim($m[1], " \t\n\r\0\x0B\"'");
    }

    private function resolveDatabasePath(string $db): string
    {
        if (str_starts_with($db, DIRECTORY_SEPARATOR) || preg_match('/^[A-Za-z]:[\\\\\/]/', $db)) {
            return $db;
        }

        return base_path(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $db));
    }

    private function ensureSqliteDatabaseFile(): void
    {
        if (config('database.default') !== 'sqlite') {
            return;
        }

        $database = config('database.connections.sqlite.database');
        if (! $database) {
            return;
        }

        $dir = dirname($database);
        if (! File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true);
        }
        if (! File::exists($database)) {
            File::put($database, '');
            $this->info('Created SQLite file: '.$database);
        }
    }

    private function runDatabaseSetupViaSubprocess(): void
    {
        $this->runArtisanProcess(['config:clear']);

        $this->info('Running migrations...');
        if ($this->option('fresh')) {
            $this->runArtisanProcess(['migrate:fresh', '--force']);
        } else {
            $this->runArtisanProcess(['migrate', '--force']);
        }

        $this->info('Seeding application...');
        $this->runArtisanProcess(['db:seed', '--force']);

        foreach (Module::allEnabled() as $module) {
            $name = $module->getName();
            $this->info("Seeding module: {$name}");
            try {
                $this->runArtisanProcess(['module:seed', $name, '--force']);
            } catch (Throwable $e) {
                $this->warn("Module seed failed ({$name}): ".$e->getMessage());
            }
        }

        $this->info('Passport keys and personal access client...');
        $this->runArtisanProcess(['passport:keys', '--force']);
        try {
            $this->runArtisanProcess([
                'passport:client',
                '--personal',
                '--name='.config('app.name').' Personal Access Client',
                '--no-interaction',
            ]);
        } catch (Throwable $e) {
            $this->warn('passport:client: '.$e->getMessage());
        }

        $this->runArtisanProcess(['mighty:ensure-passport-client']);
    }

    private function runDatabaseSetupInProcess(): void
    {
        $this->call('config:clear');

        $this->info('Running migrations...');
        if ($this->option('fresh')) {
            $this->call('migrate:fresh', ['--force' => true]);
        } else {
            $this->call('migrate', ['--force' => true]);
        }

        $this->info('Seeding application...');
        $this->call('db:seed', ['--force' => true]);

        foreach (Module::allEnabled() as $module) {
            $name = $module->getName();
            $this->info("Seeding module: {$name}");
            try {
                Artisan::call('module:seed', ['module' => $name, '--force' => true]);
                $this->line(trim(Artisan::output()));
            } catch (Throwable $e) {
                $this->warn("Module seed failed ({$name}): ".$e->getMessage());
            }
        }

        $this->info('Passport keys and personal access client...');
        try {
            Artisan::call('passport:keys', ['--force' => true]);
            $this->line(trim(Artisan::output()));
        } catch (Throwable $e) {
            $this->warn('passport:keys: '.$e->getMessage());
        }

        try {
            Artisan::call('passport:client', [
                '--personal' => true,
                '--name' => config('app.name').' Personal Access Client',
                '--no-interaction' => true,
            ]);
            $this->line(trim(Artisan::output()));
        } catch (Throwable $e) {
            $this->warn('passport:client: '.$e->getMessage());
        }

        $this->call('mighty:ensure-passport-client');
    }

    private function runArtisanProcess(array $arguments): void
    {
        $command = array_merge([PHP_BINARY, base_path('artisan')], $arguments);
        $process = new Process($command, base_path());
        $process->setTimeout(null);
        $process->run(function ($type, $buffer) {
            $this->output->write($buffer);
        });

        if (! $process->isSuccessful()) {
            throw new \RuntimeException(
                trim($process->getErrorOutput()."\n".$process->getOutput()) ?: 'Artisan subprocess failed with exit code '.$process->getExitCode()
            );
        }
    }

    private function finalizeInstallArtifacts(): void
    {
        if (! File::exists(public_path('storage'))) {
            try {
                $this->call('storage:link');
            } catch (Throwable $e) {
                $this->warn('storage:link: '.$e->getMessage());
            }
        }

        File::put(storage_path('mightySchool'), 'Welcome to NipunIndia Software');
        $this->info('Marked as installed: storage/mightySchool');
    }
}
