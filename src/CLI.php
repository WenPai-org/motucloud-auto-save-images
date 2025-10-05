<?php
namespace MotuCloud\AutoSave;

if (!defined('ABSPATH')) exit;

/**
 * WP-CLI integration for MotuCloud Auto Save Images
 */
class CLI
{
    /**
     * Reprocess a single post content to import external images.
     *
     * ## OPTIONS
     *
     * --post_id=<id>
     * : The post ID to reprocess.
     *
     * ## EXAMPLES
     *
     *     wp mcasi reprocess --post_id=123
     */
    public function reprocess($args, $assoc_args)
    {
        if (!class_exists('\WP_CLI')) {
            return;
        }
        $post_id = isset($assoc_args['post_id']) ? intval($assoc_args['post_id']) : 0;
        if (!$post_id) {
            \WP_CLI::error('Please provide --post_id');
            return;
        }
        $post = get_post($post_id);
        if (!$post) {
            \WP_CLI::error('Post not found.');
            return;
        }
        $plugin = new Plugin();
        $data = ['post_content' => $post->post_content];
        $postarr = [
            'ID' => $post->ID,
            'post_type' => $post->post_type,
            'post_content' => $post->post_content,
            'post_date' => $post->post_date,
            'post_date_gmt' => $post->post_date_gmt,
            'post_name' => $post->post_name,
        ];
        $result = $plugin->filterInsertPostData($data, $postarr);
        if ($result['post_content'] !== $post->post_content) {
            wp_update_post([
                'ID' => $post->ID,
                'post_content' => $result['post_content']
            ]);
            \WP_CLI::success('Post content updated.');
        } else {
            \WP_CLI::log('No external images detected or no changes required.');
        }
    }
}

if (defined('WP_CLI') && WP_CLI) {
    \WP_CLI::add_command('mcasi reprocess', [new CLI(), 'reprocess']);
}
