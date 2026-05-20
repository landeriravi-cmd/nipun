<?php

declare(strict_types=1);

/**
 * Training-center pages retired in favour of School ERP modules.
 * Use permanent redirects so old bookmarks settle on the replacement URLs.
 */
if (! function_exists('legacyTrainingRedirect')) {
    function legacyTrainingRedirect(string $target, int $status = 301): void
    {
        if (! headers_sent()) {
            header('Location: ' . $target, true, $status);
        }
        exit;
    }
}
