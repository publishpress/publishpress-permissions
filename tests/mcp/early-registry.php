<?php
/** Run the existing Adapter integration checks with registration before native init. */
// phpcs:ignore PublishPressStandards.Security.RequireDirectAccessGuard.Missing -- CLI-only bootstrap already rejects non-CLI requests and loads WordPress itself.
if (PHP_SAPI !== 'cli' || !isset($argv[1])) {
    exit("Usage: php early-registry.php /isolated/wp-load.php\n");
}
// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Seed the early init hook before loading WordPress to test early ability registration.
$GLOBALS['wp_filter']['init'][0][] = ['function' => static function () {
    wp_get_abilities();
}, 'accepted_args' => 0];
require $argv[1];
require __DIR__ . '/integration.php';
