<?php

namespace PublishPress\Permissions;

\defined('ABSPATH') || exit;

class MediaFilters
{
    public function __construct() {
        global $wp_post_types;
        $wp_post_types['attachment']->map_meta_cap = false;

        add_filter('map_meta_cap', [$this,'fltMapMediaMetaCap'], 2, 4);
    }

    // Work around inappropriate edit cap requirement mapped by WP core map_meta_cap().  
    // Problem with WP core is that it uses get_post_status() in WP_Query but not in map_meta_cap().
    public function fltMapMediaMetaCap($caps, $cap, $user_id, $args)
    {
        $read_cap = in_array($cap, ['read_post', 'read_page'], true);
        $metadata_cap = in_array($cap, ['edit_post_meta', 'delete_post_meta', 'add_post_meta'], true);
        $write_cap = $metadata_cap || in_array($cap, [
            'edit_post', 'edit_page', 'delete_post', 'delete_page', 'publish_post',
        ], true);

        if ((!$read_cap && !$write_cap) || empty($args[0]) || in_array('do_not_allow', $caps, true)) {
            return $caps;
        }

        $post = is_object($args[0]) ? $args[0] : get_post((int) $args[0]);

        if (!$post || 'attachment' !== $post->post_type) {
            return $caps;
        }

        if ($write_cap && (int) $user_id <= 0) {
            return ['do_not_allow'];
        }

        $post_type = get_post_type_object($post->post_type);
        $post_author_id = $post->post_author;

        if ($post->post_parent) {
            $post_status = get_post_status($post->ID);
        } elseif ('inherit' === $post->post_status) {
            $post_status = presspermit()->getOption('unattached_files_private') ? 'private' : 'publish';
        } else {
            $post_status = $post->post_status;
        }

        // For metadata, WordPress can include the literal capability to deny a protected key.
        if (!$metadata_cap) {
            $caps = array_diff($caps, [$cap]);
        }

        if ($write_cap) {
            require_once PRESSPERMIT_CLASSPATH . '/MediaEdit.php';
            $args = array_merge($args, compact('post', 'post_status', 'post_type', 'post_author_id'));
            $caps = MediaEdit::mapMetaCap($caps, $cap, $user_id, $args);

            return $caps ?: ['do_not_allow'];
        }

        $status_obj = get_post_status_object($post_status);
        if (!$status_obj) {
            return ['do_not_allow'];
        }

        if ($status_obj->public || ($status_obj->private && $user_id == $post_author_id)) {
            $caps[] = $post_type->cap->read;
            return $caps;
        }

        if ($status_obj->private || presspermit()->moduleActive('file-access')) {
            $caps[] = $post_type->cap->read_private_posts;
        } else {
            $caps = map_meta_cap('edit_post', $user_id, $post->ID);
        }

        return apply_filters('presspermit_map_attachment_read_caps', $caps, $post, $user_id);
    }
}
