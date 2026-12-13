<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

// Start a session without cookies: the tests read and write $_SESSION directly.
ini_set('session.use_cookies', '0');
ini_set('session.cache_limiter', '');
session_start();
