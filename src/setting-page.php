<?php if (!defined('ABSPATH')) exit(); ?>

<div class="wrap">
    <h2><?php _e('MotuCloud Auto Save Images', 'motucloud-auto-save-images'); ?></h2>

    <?php if (isset($message)) : ?>
    <div id="setting-error-settings_updated" class="updated settings-error">
        <p><strong><?php echo esc_html($message); ?></strong></p>
    </div>
    <?php endif; ?>

    <div id="poststuff">
        <?php $mcasi_net = function_exists('is_multisite') && is_multisite() ? \MotuCloud\AutoSave\Plugin::getNetworkOptions() : null; ?>
        <?php if (!empty($mcasi_net['enforce'])): ?>
            <div class="notice notice-warning" style="margin-top:12px;"><p><strong><?php _e('Network settings are enforced. Site-level settings shown below are ignored.', 'motucloud-auto-save-images'); ?></strong></p></div>
        <?php endif; ?>
        <div id="post-body" class="metabox-holder columns-2">
            <div id="post-body-content" style="position: relative">
                <div class="stuffbox" style="padding: 0 20px">
                    <form method="POST" action="options.php">
                        <?php
                            settings_fields('mcasi');
                            // Extra nonce for reset-only secondary form below
                            echo wp_nonce_field('mcasi_settings');
                        ?>
                        <table class="form-table">
                            <tr valign="top">
                                <th scope="row">
                                    <label for="base_url">
                                        <?php _e('Base URL:', 'motucloud-auto-save-images'); ?>
                                    </label>
                                </th>
                                <td>
                                    <input type="text" name="mcasi_settings[base_url]" value="<?php echo esc_attr(self::getOption('base_url')); ?>" class="regular-text" dir="ltr" />
                                    <p class="description"><?php _e('New base URL for images after upload. Examples:', 'motucloud-auto-save-images'); ?> <code>https://example.com</code>, <code>https://cdn.example.com</code>, <code>/</code></p>
                                </td>
                            </tr>
                            <tr valign="top">
                                <th scope="row">
                                    <label for="image_name">
                                        <?php _e('Image Name:', 'motucloud-auto-save-images'); ?>
                                    </label>
                                </th>
                                <td>
                                    <input type="text" name="mcasi_settings[image_name]" value="<?php echo esc_attr(self::getOption('image_name')); ?>" class="regular-text" dir="ltr" />
                                    <p class="description">
                                        <?php printf(__('Patterns: %s', 'motucloud-auto-save-images'), '<code dir="ltr">%filename%</code>, <code dir="ltr">%image_alt%</code>, <code dir="ltr">%url%</code>, <code dir="ltr">%today_date%</code>, <code dir="ltr">%year%</code>, <code dir="ltr">%month%</code>, <code dir="ltr">%today_day%</code>, <code dir="ltr">%post_date%</code>, <code dir="ltr">%post_year%</code>, <code dir="ltr">%post_month%</code>, <code dir="ltr">%post_day%</code>, <code dir="ltr">%random%</code>, <code dir="ltr">%timestamp%</code>, <code dir="ltr">%postname%</code>, <code dir="ltr">%post_id%</code>') ?>
                                    </p>
                                </td>
                            </tr>
                            <tr valign="top">
                                <th scope="row">
                                    <label for="alt_name">
                                        <?php _e('Alt Name:', 'motucloud-auto-save-images'); ?>
                                    </label>
                                </th>
                                <td>
                                    <input type="text" name="mcasi_settings[alt_name]" value="<?php echo esc_attr(self::getOption('alt_name')); ?>" class="regular-text" dir="ltr" />
                                    <p class="description">
                                        <?php printf(__('Patterns: %s', 'motucloud-auto-save-images'), '<code dir="ltr">%filename%</code>, <code dir="ltr">%image_alt%</code>, <code dir="ltr">%url%</code>, <code dir="ltr">%today_date%</code>, <code dir="ltr">%year%</code>, <code dir="ltr">%month%</code>, <code dir="ltr">%today_day%</code>, <code dir="ltr">%post_date%</code>, <code dir="ltr">%post_year%</code>, <code dir="ltr">%post_month%</code>, <code dir="ltr">%post_day%</code>, <code dir="ltr">%random%</code>, <code dir="ltr">%timestamp%</code>, <code dir="ltr">%postname%</code>, <code dir="ltr">%post_id%</code>') ?>
                                    </p>
                                </td>
                            </tr>
                            <?php if (function_exists('image_make_intermediate_size')) : ?>
                                <?php $editor_supports = wp_image_editor_supports(); ?>
                                <tr valign="top" <?php echo !$editor_supports ? 'style="background-color:#dedede;color:#6d6d6d;opacity:.8;"' : '' ?> >
                                    <th scope="row">
                                        <label <?php echo !$editor_supports ? 'style="color:#6d6d6d;"' : '' ?>><?php _e('Image Size:', 'motucloud-auto-save-images'); ?></label>
                                        <?php if (!$editor_supports) : ?>
                                        <small style="color:#6d6d6d;">(<?php _e('Inactive', 'motucloud-auto-save-images') ?>)</small>
                                        <?php endif; ?>
                                    </th>
                                    <td>
                                        <label for="max_width"><?php _e('Max Width', 'motucloud-auto-save-images'); ?></label>
                                        <input name="mcasi_settings[max_width]" type="number" step="5" min="0" id="max_width" placeholder="600" class="small-text" value="<?php echo esc_attr(self::getOption('max_width')); ?>" <?php echo !$editor_supports ? 'disabled' : '' ?>>
                                        <label for="max_height"><?php _e('Max Height', 'motucloud-auto-save-images'); ?></label>
                                        <input name="mcasi_settings[max_height]" type="number" step="5" min="0" id="max_height" placeholder="400" class="small-text" value="<?php echo esc_attr(self::getOption('max_height')); ?>" <?php echo !$editor_supports ? 'disabled' : '' ?>>
                                        <p class="description"><?php _e('Leave empty to keep the original size.', 'motucloud-auto-save-images'); ?></p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                            <tr valign="top">
                                <th scope="row">
                                    <label for="timeout"><?php _e('Request Timeout (seconds):', 'motucloud-auto-save-images'); ?></label>
                                </th>
                                <td>
                                    <input name="mcasi_settings[timeout]" type="number" step="1" min="1" id="timeout" class="small-text" value="<?php echo esc_attr(self::getOption('timeout')); ?>">
                                </td>
                            </tr>
                            <tr valign="top">
                                <th scope="row">
                                    <label for="max_download_mb"><?php _e('Max Download Size (MB):', 'motucloud-auto-save-images'); ?></label>
                                </th>
                                <td>
                                    <input name="mcasi_settings[max_download_mb]" type="number" step="1" min="1" id="max_download_mb" class="small-text" value="<?php echo esc_attr(self::getOption('max_download_mb')); ?>">
                                </td>
                            </tr>
                            <tr valign="top">
                                <th scope="row">
                                    <label for="exclude_post_types">
                                        <?php _e('Exclude Post Types:', 'motucloud-auto-save-images'); ?>
                                    </label>
                                </th>
                                <td>
                                    <p>
                                        <?php $excludePostTypes = self::getOption('exclude_post_types'); ?>
                                        <?php foreach (get_post_types() as $post_type): ?>
                                            <label>
                                                <input type="checkbox" name="mcasi_settings[exclude_post_types][]" value="<?php echo esc_attr($post_type) ?>" <?php echo is_array($excludePostTypes) && in_array($post_type, $excludePostTypes, true) ? 'checked' : ''; ?>> <?php echo esc_html($post_type) ?>
                                                <br>
                                            </label>
                                        <?php endforeach; ?>
                                    </p>
                                    <p class="description"><?php _e('Select post types to exclude from automatic uploading.', 'motucloud-auto-save-images'); ?></p>
                                </td>
                            </tr>
                            <tr valign="top">
                                <th scope="row">
                                    <label for="exclude_urls">
                                        <?php _e('Exclude Domains:', 'motucloud-auto-save-images'); ?>
                                    </label>
                                </th>
                                <td>
                                    <p><?php _e('One domain per line.', 'motucloud-auto-save-images'); ?></p>
                                    <p><textarea name="mcasi_settings[exclude_urls]" rows="8" cols="50" id="exclude_urls" class="large-text code" placeholder="https://example.com&#10;https://cdn.example.com"><?php echo esc_textarea(self::getOption('exclude_urls')); ?></textarea></p>
                                </td>
                            </tr>
                        </table>
                        <p class="submit">
                            <?php submit_button(null, 'primary', 'submit', false); ?>
                        </p>
                    </form>
                    <form method="POST" style="margin-top: 8px;">
                        <?php echo wp_nonce_field('mcasi_settings'); ?>
                        <?php submit_button(__('Reset Options', 'motucloud-auto-save-images'), 'small', 'reset', false, array(
                            'onclick' => 'return confirm("'. esc_js(__('Are you sure to reset all options to defaults?', 'motucloud-auto-save-images')) .'");'
                        )) ?>
                    </form>
                </div>
            </div>
            <div id="postbox-container-1" class="postbox-container">
                <div class="postbox">
                    <h2 class="hndle ui-sortable-handle"><strong><?php _e('Information', 'motucloud-auto-save-images'); ?></strong></h2>
                    <div class="inside">
                        <div class="main">
                            <ul>
                                <li class="dashicons-before dashicons-admin-links" style="color: #82878c">
                                    <a href="https://MotuCloud.com" style="text-decoration: none" target="_blank"><?php _e('Official Website', 'motucloud-auto-save-images'); ?></a>
                                </li>
                            </ul>
                            <hr>
                            <p><?php _e('MotuCloud Auto Save Images helps you import external images into your site automatically on save.', 'motucloud-auto-save-images'); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <br class="clear">
    </div>
</div>
