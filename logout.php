<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

unset($_SESSION['user']);
set_flash('success', 'You have been logged out.');

redirect('/GiriRajSteel/');
