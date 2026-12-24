<?php
// Run: php tests/unit/revision-limit-permissions.php
// "Limit to" Edit permissions on a post also apply to its revisions. #2757
namespace {
    // phpcs:ignore PublishPressStandards.Security.RequireDirectAccessGuard.Missing -- Standalone CLI test initializes its own WordPress stubs; tests are excluded from release exports.
    define('ABSPATH', __DIR__ . '/../../');
    define('PUBLISHPRESS_REVISIONS_VERSION', '4.4.2');
    require ABSPATH . 'modules/presspermit-collaboration/classes/Permissions/Collab/Revisions/CapabilityFilters.php';

    // Posts 1 and 2 have revisions 11 and 12. Post 1 is in term 101, post 2 in term 102.
    function rvy_in_revision_workflow($id) { return $id > 10; }
    function rvy_post_id($id) { return $id > 10 ? $id - 10 : $id; }
    function rvy_get_option($name) { return get_option("rvy_$name"); }
    function get_option($name) { return $GLOBALS['options'][$name] ?? false; }
    function did_action($hook) { return 0; }
    function is_wp_error($value) { return false; }
    function get_post_field($field, $id) { return 1 === $id ? 7 : 8; }
    function wp_get_object_terms($id, $taxonomy, $args) { return [(string) (100 + $id)]; }
    function presspermit() { return $GLOBALS['pp']; }

    $GLOBALS['pp'] = new class {
        public $ID = 8;
        public $posts = [];
        public $terms = [];
        public function getUser() { return $this; }
        public function getOption($name) { return get_option($name); }
        public function getEnabledTaxonomies($args) { return ['category']; }
        public function getExceptionTerms($op, $mod, $type, $taxonomy, $args) { return $this->terms[$mod] ?? []; }
        public function getExceptionPosts($op, $mod, $type, $args = [])
        {
            $ids = $this->posts[$mod] ?? [];
            return !empty($args['status']) ? ($ids ? ['' => $ids] : []) : $ids;
        }
    };

    $class = new ReflectionClass('PublishPress\Permissions\Collab\Revisions\CapabilityFilters');
    $type = 0;
    $count = 0;

    // Expected: true = role capabilities returned, false = required capability withheld, null = permissions query runs.
    $check = function ($label, $revision_id, $expected, $posts, $terms = [], $options = []) use ($class, &$type, &$count) {
        $GLOBALS['pp']->posts = $posts;
        $GLOBALS['pp']->terms = $terms;
        $GLOBALS['options'] = $options + ['rvy_apply_post_exceptions' => 1];

        $vars = $class->newInstanceWithoutConstructor()->has_post_cap_vars(null, ['edit_others_revisions' => true], ['edit_post'], [
            'post_id' => $revision_id,
            'post_type' => 'type' . ++$type, // exception IDs are buffered per post type
            'required_operation' => 'edit',
            'orig_reqd_caps' => ['edit_others_revisions'],
        ]);

        $actual = $vars['return_caps']['edit_others_revisions'] ?? null;
        if ($actual !== $expected) {
            throw new LogicException("$label: got " . var_export($actual, true)); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export -- Standalone test output.
        }
        $count++;
    };

    $check('no limitation', 12, true, []);
    $check('revision of included post', 11, true, ['include' => ['1']]);
    $check('revision of other post', 12, false, ['include' => ['1']]);
    $check('all posts blocked by default', 11, false, ['include' => [0]]);
    $check('setting disabled', 12, true, ['include' => ['1']], [], ['rvy_apply_post_exceptions' => 0]);
    $check('blocked post still uses the query', 12, null, ['exclude' => [2]]);
    $check('enabled post still uses the query', 12, null, ['include' => [1], 'additional' => [2]]);

    $check('post in included term', 11, true, [], ['include' => [101]]);
    $check('post outside included term', 12, false, [], ['include' => [101]]);
    $check('enabled term overrides term limitation', 12, true, [], ['include' => [101], 'additional' => [102]]);
    $check('enabled term overrides post limitation', 12, true, ['include' => [1]], ['additional' => [102]]);
    $check('post limitation has priority', 12, false, ['include' => [1]], ['additional' => [102]], ['post_blockage_priority' => 1]);
    $check('own post ignores term limitation', 12, true, [], ['include' => [101]], ['own_posts_ignore_term_edit_restrictions' => 1]);

    echo "OK ($count revision limitation assertions)\n";
}
