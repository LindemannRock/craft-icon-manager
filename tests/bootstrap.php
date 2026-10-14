<?php

/**
 * PHPUnit bootstrap for the icon-manager plugin.
 *
 * Delegates to the shared base-plugin bootstrap, which initialises Craft as a
 * console application. Tests run against the live DDEV database — there is no
 * transactional rollback. Cleanup uses exact owned IDs and temporary paths (see `tests/TestCase.php`).
 *
 * @since 5.14.0
 */

declare(strict_types=1);

$baseBootstrap = null;
foreach ([
    dirname(__DIR__) . '/vendor/lindemannrock/craft-plugin-base/src/testing/bootstrap.php',
    dirname(__DIR__, 3) . '/vendor/lindemannrock/craft-plugin-base/src/testing/bootstrap.php',
] as $candidate) {
    if (is_file($candidate)) {
        $baseBootstrap = $candidate;
        break;
    }
}
if ($baseBootstrap === null) {
    fwrite(STDERR, "Base plugin testing bootstrap not found in package or workspace vendor.\n");
    exit(1);
}
require_once $baseBootstrap;
$projectRoot = $_SERVER['CRAFT_TEST_PROJECT_ROOT'] ?? null;
\lindemannrock\base\testing\bootstrap(is_string($projectRoot) && $projectRoot !== '' ? $projectRoot : null);

// Let the exact fixture shutdown handlers run when a local runner is interrupted.
if (function_exists('pcntl_async_signals')) {
    pcntl_async_signals(true);
    foreach ([SIGINT, SIGTERM, SIGHUP] as $signal) {
        pcntl_signal($signal, static function(int $received): void {
            exit(128 + $received);
        });
    }
}
