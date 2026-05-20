<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/legacy-training-redirect.php';

requireFranchiseOrStaffPanel();
legacyTrainingRedirect('student-fee-plans.php');
