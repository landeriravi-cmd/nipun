<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/legacy-training-redirect.php';

requireFranchiseOrStaffPanel();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id > 0) {
    legacyTrainingRedirect('fees-receipt.php?id=' . $id);
}
legacyTrainingRedirect('fees-receipt.php');
