<?php

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('error', 'Please login to continue.');
        redirect('/GiriRajSteel/Login.php');
    }
}

function require_admin(): void
{
    require_login();

    if (!is_admin()) {
        set_flash('error', 'Admin access required.');
        redirect('/GiriRajSteel/Login.php');
    }
}
