<?php

return [
    'codeniche' => [
        'domain_register_check' => env('CODENICHE_DOMAIN_CHECK', 'https://support-ticket.codenichebd.com/api/domain-register-check'),
    ],

    /*
    | Set INSTALL_SKIP_REMOTE_LICENSE=true in .env for local development when the
    | vendor license API is unreachable (firewall, SSL, or offline). Never use
    | on production without a valid license.
    */
    'skip_remote_license' => filter_var(env('INSTALL_SKIP_REMOTE_LICENSE', false), FILTER_VALIDATE_BOOLEAN),
];
