<?php
declare(strict_types=1);

require_once __DIR__ . '/seed_lib.php';

SeedLib::start('Nipun Medium Realistic Seeder - Orchestrator');
$pdo = SeedLib::pdo();

$args = $argv ?? [];
$doReset = in_array('--reset', $args, true);
$yes = in_array('--yes', $args, true);

if ($doReset) {
    if (!$yes) {
        SeedLib::warn('Reset requested but confirmation missing.');
        SeedLib::line('Run with: php scripts/seed_all.php --reset --yes');
        exit(1);
    }
    SeedLib::section('Preflight Reset');
    try {
        SeedLib::resetOperationalData($pdo);
        SeedLib::ok('Operational tables reset. Preserved: system_settings + admin user.');
    } catch (Throwable $e) {
        SeedLib::fail('Reset failed: ' . $e->getMessage());
        exit(1);
    }
} else {
    SeedLib::section('Preflight');
    SeedLib::warn('No reset executed. Using current database state.');
    SeedLib::line('Tip: run with --reset --yes for deterministic clean seeding.');
}

$steps = [
    'seed_courses_subjects_questions.php',
    'seed_exam_papers.php',
    'seed_franchises_wallets.php',
    'seed_assets_files.php',
    'seed_students_full.php',
    'seed_exams_results_certificates.php',
    'seed_report.php',
];

foreach ($steps as $step) {
    SeedLib::section("Running {$step}");
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . DIRECTORY_SEPARATOR . $step);
    passthru($cmd, $code);
    if ($code !== 0 && $step !== 'seed_report.php') {
        SeedLib::fail("Step failed: {$step} (exit {$code})");
        exit($code);
    }
}

SeedLib::line('');
SeedLib::ok('Seeder pipeline completed.');
SeedLib::line('Entry point finished: scripts/seed_all.php');
exit(0);
