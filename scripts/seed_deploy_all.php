<?php
declare(strict_types=1);

require_once __DIR__ . '/seed_lib.php';
require_once __DIR__ . '/seed_deploy_config.php';

SeedLib::start('Deployment Lifecycle Seeder - ' . DeploySeedConfig::SCENARIO_CODE);
$pdo = SeedLib::pdo();

$args = $argv ?? [];
$doReset = in_array('--reset', $args, true);
$yes = in_array('--yes', $args, true);

if ($doReset) {
    if (!$yes) {
        SeedLib::warn('Reset requested but confirmation missing.');
        SeedLib::line('Run with: php scripts/seed_deploy_all.php --reset --yes');
        exit(1);
    }
    SeedLib::section('Preflight Reset');
    try {
        SeedLib::resetOperationalData($pdo);
        SeedLib::ok('Operational tables reset. Preserved: system_settings + one admin user.');
    } catch (Throwable $e) {
        SeedLib::fail('Reset failed: ' . $e->getMessage());
        exit(1);
    }
} else {
    SeedLib::section('Preflight');
    SeedLib::warn('No reset executed. Existing data may affect exact target counts.');
}

$steps = [
    'seed_assets_files.php',
    'seed_deploy_courses.php',
    'seed_deploy_franchises.php',
    'seed_deploy_students.php',
    'seed_deploy_exams_docs.php',
    'seed_deploy_ops.php',
    'seed_deploy_report.php',
];

foreach ($steps as $step) {
    SeedLib::section("Running {$step}");
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . DIRECTORY_SEPARATOR . $step);
    passthru($cmd, $code);
    if ($code !== 0 && $step !== 'seed_deploy_report.php') {
        SeedLib::fail("Step failed: {$step} (exit {$code})");
        exit($code);
    }
}

SeedLib::line('');
SeedLib::ok('Deployment lifecycle seeding completed.');
SeedLib::line('Entry point: scripts/seed_deploy_all.php');
exit(0);

