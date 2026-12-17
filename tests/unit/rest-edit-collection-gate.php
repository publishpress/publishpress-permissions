<?php
// Run: php tests/unit/rest-edit-collection-gate.php
// phpcs:ignore PublishPressStandards.Security.RequireDirectAccessGuard.Missing -- Standalone CLI test initializes its own WordPress stubs; tests are excluded from release exports.
define('ABSPATH', __DIR__ . '/../../');
define('REST_REQUEST', true);
require ABSPATH . 'classes/PublishPress/Permissions/PostFilters.php';
class Fields {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Test request stub reads synthetic input; nonce authorization is exercised by the code under test.
    public static function empty_REQUEST($key) { return empty($_REQUEST[$key]); }
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Test request stub preserves synthetic input for the authorization assertions; nonce and input handling are tested in the real caller.
    public static function REQUEST_key($key) { return $_REQUEST[$key] ?? ''; }
}
class_alias('Fields', 'PublishPress\Permissions\PWP');
function is_admin() { return false; }
function apply_filters($hook,$value,...$args) { return $value; }
function presspermit() { return $GLOBALS['permission_service']; }
$permission_service = new class {
    public $checks = 0;
    public function isUserUnfiltered($id, $args) { $this->checks++; return true; }
};
// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Intentional mock WordPress global used by the code under test.
$current_user = (object) ['ID' => 12]; $pagenow = '';
$filters = (new ReflectionClass('PublishPress\Permissions\PostFilters'))->newInstanceWithoutConstructor();
$_POST = []; $_SERVER['REQUEST_METHOD'] = 'GET';
foreach (['edit', 'view'] as $context) {
    $_REQUEST = ['context' => $context, 'include' => '34'];
    $filters->fltPostsClauses(['where' => 'ID = 34'], (object) ['query_vars' => ['post__in' => [34]]]);
}
if ($permission_service->checks !== 2) throw new RuntimeException('REST context bypassed the permission service');
echo "OK: edit and view collections both reach the permission service\n";
