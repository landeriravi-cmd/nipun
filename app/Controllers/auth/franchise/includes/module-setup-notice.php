<?php

declare(strict_types=1);

if (! function_exists('franchiseModuleSetupRequiredMessage')) {
    function franchiseModuleSetupRequiredMessage(string $moduleLabel = 'This module'): string
    {
        $label = trim($moduleLabel);
        if ($label === '') {
            $label = 'This module';
        }

        return $label . ' needs database setup before it can be used. Ask your administrator to run the latest files in scripts/db_migration_*.php on the server, then refresh this page.';
    }
}
