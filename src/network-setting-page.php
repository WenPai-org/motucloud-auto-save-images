<?php if (!defined('ABSPATH')) exit(); ?>

<div class="wrap">
    <h2><?php _e('MotuCloud Auto Save Images (Network)', 'motucloud-auto-save-images'); ?></h2>

    <?php if (isset($message)) : ?>
    <div id="setting-error-settings_updated" class="updated settings-error">
        <p><strong><?php echo esc_html($message); ?></strong></p>
    </div>
    <?php endif; ?>

    <div id="poststuff">
        <div id="post-body" class="metabox-holder columns-2">
            <div id="post-body-content" style="position: relative">
                <div class="stuffbox" style="padding: 0 20px">
                    <form method="POST">
                        <?php echo wp_nonce_field('mcasi_network_settings'); ?>
                        <table class="form-table">
                            <tr valign="top">
                                <th scope="row">
                                    <label>
                                        <?php _e('Enforce network settings on all sites', 'motucloud-auto-save-images'); ?>
                                    </label>
                                </th>
                                <td>
                                    <?php $net = \MotuCloud\AutoSave\Plugin::getNetworkOptions(); ?>
                                    <label>
                                        <input type="checkbox" name="mcasi_network_settings[enforce]" value="1" <?php checked(!empty($net['enforce'])); ?>>
                                        <?php _e('When enabled, site-level settings are ignored.', 'motucloud-auto-save-images'); ?>
                                    </label>
                                </td>
                            </tr>
                            <tr valign="top">
                                <th scope="row">
                                    <label for="base_url">
                                        <?php _e('Base URL:', 'motucloud-auto-save-images'); ?>
                                    </label>
                                </th>
                                <td>
                                    <input type="text" name="mcasi_network_settings[base_url]" value="<?php echo esc_attr($net['base_url']); ?>" class="regular-text" dir="ltr" />
                                    <p class="description"><?php _e('Network default base URL for images. Sites can override unless enforcement is enabled.', 'motucloud-auto-save-images'); ?></p>
                                </td>
                            </tr>
                            <tr valign="top">
                                <th scope="row">
                                    <label for="image_name">
                                        <?php _e('Image Name:', 'motucloud-auto-save-images'); ?>
                                    </label>
                                </th>
                                <td>
                                    <input type="text" name="mcasi_network_settings[image_name]" value="<?php echo esc_attr($net['image_name']); ?>" class="regular-text" dir="ltr" />
                                </td>
                            </tr>
                            <tr valign="top">
                                <th scope="row">
                                    <label for="alt_name">
                                        <?php _e('Alt Name:', 'motucloud-auto-save-images'); ?>
                                    </label>
                                </th>
                                <td>
                                    <input type="text" name="mcasi_network_settings[alt_name]" value="<?php echo esc_attr($net['alt_name']); ?>" class="regular-text" dir="ltr" />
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
                                        <input name="mcasi_network_settings[max_width]" type="number" step="5" min="0" id="max_width" placeholder="600" class="small-text" value="<?php echo esc_attr($net['max_width']); ?>" <?php echo !$editor_supports ? 'disabled' : '' ?>>
                                        <label for="max_height"><?php _e('Max Height', 'motucloud-auto-save-images'); ?></label>
                                        <input name="mcasi_network_settings[max_height]" type="number" step="5" min="0" id="max_height" placeholder="400" class="small-text" value="<?php echo esc_attr($net['max_height']); ?>" <?php echo !$editor_supports ? 'disabled' : '' ?>>
                                    </td>
                                </tr>
                            <?php endif; ?>
                            <tr valign="top">
                                <th scope="row">
                                    <label for="timeout"><?php _e('Request Timeout (seconds):', 'motucloud-auto-save-images'); ?></label>
                                </th>
                                <td>
                                    <input name="mcasi_network_settings[timeout]" type="number" step="1" min="1" id="timeout" class="small-text" value="<?php echo esc_attr($net['timeout']); ?>">
                                </td>
                            </tr>
                            <tr valign="top">
                                <th scope="row">
                                    <label for="max_download_mb"><?php _e('Max Download Size (MB):', 'motucloud-auto-save-images'); ?></label>
                                </th>
                                <td>
                                    <input name="mcasi_network_settings[max_download_mb]" type="number" step="1" min="1" id="max_download_mb" class="small-text" value="<?php echo esc_attr($net['max_download_mb']); ?>">
                                </td>
                            </tr>
                            <tr valign="top">
                                <th scope="row">
                                    <label for="exclude_post_types">
                                        <?php _e('Exclude Post Types (Network Default):', 'motucloud-auto-save-images'); ?>
                                    </label>
                                </th>
                                <td>
                                    <p>
                                        <?php foreach (get_post_types() as $post_type): ?>
                                            <label>
                                                <input type="checkbox" name="mcasi_network_settings[exclude_post_types][]" value="<?php echo esc_attr($post_type) ?>" <?php echo is_array($net['exclude_post_types']) && in_array($post_type, $net['exclude_post_types'], true) ? 'checked' : ''; ?>> <?php echo esc_html($post_type) ?>
                                                <br>
                                            </label>
                                        <?php endforeach; ?>
                                    </p>
                                </td>
                            </tr>
                            <tr valign="top">
                                <th scope="row">
                                    <label for="exclude_urls">
                                        <?php _e('Exclude Domains (Network Default):', 'motucloud-auto-save-images'); ?>
                                    </label>
                                </th>
                                <td>
                                    <p><textarea name="mcasi_network_settings[exclude_urls]" rows="8" cols="50" id="exclude_urls" class="large-text code" placeholder="https://example.com&#10;https://cdn.example.com"><?php echo esc_textarea($net['exclude_urls']); ?></textarea></p>
                                </td>
                            </tr>
                        </table>
                        <p class="submit">
                            <?php submit_button(__('Save Network Settings', 'motucloud-auto-save-images'), 'primary', 'submit', false); ?>
                        </p>
                    </form>
                    <form method="POST" style="margin-top: 8px;">
                        <?php echo wp_nonce_field('mcasi_network_settings'); ?>
                        <?php submit_button(__('Reset Network Options', 'motucloud-auto-save-images'), 'small', 'reset_network', false, array(
                            'onclick' => 'return confirm("'. esc_js(__('Are you sure to reset all network options to defaults?', 'motucloud-auto-save-images')) .'");'
                        )) ?>
                    </form>
                </div>
            </div>
            <div id="postbox-container-1" class="postbox-container">
                <div class="postbox">
                    <h2 class="hndle ui-sortable-handle"><strong><?php _e('Information', 'motucloud-auto-save-images'); ?></strong></h2>
                    <div class="inside">
                        <div class="main">
                            <p><?php _e('When enforcement is enabled, site-level settings are ignored and only the network settings are used.', 'motucloud-auto-save-images'); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <br class="clear">
    </div>
</div>
