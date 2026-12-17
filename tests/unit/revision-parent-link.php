<?php
// Run: php tests/unit/revision-parent-link.php
namespace {
    // phpcs:ignore PublishPressStandards.Security.RequireDirectAccessGuard.Missing -- Standalone CLI test initializes its own WordPress stubs; tests are excluded from release exports.
    define('ABSPATH', __DIR__ . '/../../');
    define('PRESSPERMIT_COLLAB_CLASSPATH', ABSPATH . 'modules/presspermit-collaboration/classes/Permissions/Collab');
    require PRESSPERMIT_COLLAB_CLASSPATH . '/AdminFilters.php';

    class PageParentFilterReached extends Exception {}

    function presspermit() { return $GLOBALS['pp']; }

    $GLOBALS['pp'] = new class {
        public function filteringEnabled() { throw new PageParentFilterReached(); }
    };

    $class = new ReflectionClass('PublishPress\Permissions\Collab\AdminFilters');
    $filters = $class->newInstanceWithoutConstructor();
    $source = $class->getProperty('revision_source_id');

    // WordPress builds a revision of post 821, then inserts it with post_parent = 821.
    $fields = ['post_title' => 'Title'];
    if ($filters->fltLogRevisionSource($fields, ['ID' => 821, 'post_type' => 'page']) !== $fields) {
        throw new LogicException('Revision fields changed');
    }
    if ($filters->fltPageParent(821) !== 821) throw new LogicException('Revision lost its parent');

    // Any other parent still goes through the page parent filter.
    try {
        $filters->fltPageParent(9);
        throw new LogicException('Page parent filter skipped for another parent');
    } catch (PageParentFilterReached $e) {}

    // A WP_Post object works as the source too.
    $filters->fltLogRevisionSource($fields, (object) ['ID' => 34]);
    if ($source->getValue($filters) !== 34) throw new LogicException('Object source not logged');

    // The log is cleared once the revision is saved.
    $filters->actClearRevisionSource();
    if ($source->getValue($filters) !== 0) throw new LogicException('Revision source not cleared');
    try {
        $filters->fltPageParent(34);
        throw new LogicException('Page parent filter skipped after the revision was saved');
    } catch (PageParentFilterReached $e) {}

    echo "OK: revisions keep their parent, other parents are still filtered\n";
}
