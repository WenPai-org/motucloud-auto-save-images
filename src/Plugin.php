<?php
namespace MotuCloud\AutoSave;

if (!defined('ABSPATH')) exit;

class Plugin
{
    const WP_OPTIONS_KEY = 'mcasi_settings';
    const WP_SITE_OPTIONS_KEY = 'mcasi_network_settings';

    private static $_options;
    private static $_network_options;
    private array $download_cache = [];

    public function run(): void
    {
        add_action('plugins_loaded', [$this, 'initTextdomain']);
        add_action('admin_menu', [$this, 'addAdminMenu']);
        add_action('network_admin_menu', [$this, 'addNetworkAdminMenu']);
        add_action('admin_init', [$this, 'registerSettings']);
        add_filter('wp_insert_post_data', [$this, 'filterInsertPostData'], 10, 2);
    }

    public function initTextdomain(): void
    {
        load_plugin_textdomain('motucloud-auto-save-images', false, basename(MCASI_DIR) . '/languages');
    }

    public function addAdminMenu(): void
    {
        add_options_page(
            __('MotuCloud Auto Save Images', 'motucloud-auto-save-images'),
            __('MotuCloud Auto Save Images', 'motucloud-auto-save-images'),
            'manage_options',
            'motucloud-auto-save-images',
            [$this, 'settingPage']
        );
    }

    public function addNetworkAdminMenu(): void
    {
        add_submenu_page(
            'settings.php',
            __('MotuCloud Auto Save Images (Network)', 'motucloud-auto-save-images'),
            __('MotuCloud Auto Save Images', 'motucloud-auto-save-images'),
            'manage_network_options',
            'motucloud-auto-save-images-network',
            [$this, 'networkSettingPage']
        );
    }

    private static function defaults(): array
    {
        return [
            'base_url' => get_bloginfo('url'),
            'image_name' => '%filename%',
            'alt_name' => '%image_alt%',
            'max_width' => '',
            'max_height' => '',
            'exclude_urls' => '',
            'exclude_post_types' => [],
            'timeout' => 15,
            'max_download_mb' => 10,
        ];
    }

    public static function getOptions(): array
    {
        if (static::$_options) {
            return static::$_options;
        }
        $defaults = self::defaults();
        $siteStored = get_option(self::WP_OPTIONS_KEY, []);
        if (!is_array($siteStored)) $siteStored = [];
        $effective = wp_parse_args($siteStored, $defaults);

        if (is_multisite()) {
            $net = self::getNetworkOptions();
            $enforce = isset($net['enforce']) ? (bool)$net['enforce'] : false;
            $netSettings = array_intersect_key($net, $defaults);
            if ($enforce) {
                $effective = wp_parse_args($netSettings, $defaults);
            } else {
                // network defaults < site overrides
                $effective = wp_parse_args($siteStored, wp_parse_args($netSettings, $defaults));
            }
        }

        return static::$_options = $effective;
    }

    public static function resetOptionsToDefaults(): bool
    {
        $defaults = self::defaults();
        static::$_options = $defaults;
        return update_option(self::WP_OPTIONS_KEY, $defaults);
    }

    public static function getOption(string $key, $default = null)
    {
        $options = static::getOptions();
        return array_key_exists($key, $options) ? $options[$key] : $default;
    }

    public static function getNetworkOptions(): array
    {
        if (!is_multisite()) {
            return array_merge(['enforce' => false], self::defaults());
        }
        if (static::$_network_options) {
            return static::$_network_options;
        }
        $defaults = array_merge(['enforce' => false], self::defaults());
        $stored = get_site_option(self::WP_SITE_OPTIONS_KEY, []);
        if (!is_array($stored)) $stored = [];
        return static::$_network_options = wp_parse_args($stored, $defaults);
    }

    public static function resetNetworkOptionsToDefaults(): bool
    {
        if (!is_multisite()) return false;
        $defaults = array_merge(['enforce' => false], self::defaults());
        static::$_network_options = $defaults;
        return update_site_option(self::WP_SITE_OPTIONS_KEY, $defaults);
    }

    public function replaceDeprecatedPatterns(string $pattern): string
    {
        $patterns = [
            '%date%' => '%today_date%',
            '%day%' => '%today_day%',
        ];
        return preg_replace_callback('/%(date|day)%/', function ($m) use ($patterns) {
            $key = '%' . $m[1] . '%';
            return $patterns[$key] ?? $m[0];
        }, $pattern);
    }

    public function filterInsertPostData(array $data, array $postarr): array
    {
        if (wp_is_post_revision($postarr['ID']) ||
            wp_is_post_autosave($postarr['ID']) ||
            (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)) {
            return $data;
        }

        $excludePostTypes = self::getOption('exclude_post_types');
        if (is_array($excludePostTypes) && in_array($postarr['post_type'], $excludePostTypes, true)) {
            return $data;
        }

        $content = stripslashes($postarr['post_content'] ?? '');
        $processed = $this->processContent($content, $postarr);
        if ($processed !== null) {
            $data['post_content'] = $processed;
        }
        return $data;
    }

    private function processContent(string $content, array $postarr): ?string
    {
        $original = $content;
        $updated = false;

        if (class_exists('WP_HTML_Tag_Processor')) {
            $processor = new \WP_HTML_Tag_Processor($content);
            while ($processor->next_tag('img')) {
                $src = $processor->get_attribute('src');
                if (!$src) {
                    continue;
                }
                $alt = $processor->get_attribute('alt');
                $imageData = $this->importImage($src, $alt, $postarr);
                if (!$imageData) {
                    continue;
                }
                $finalUrl = $this->finalizeUrl($imageData['url']);
                $processor->set_attribute('src', $finalUrl);
                // Remove external srcset to avoid mixed content or stale URLs
                $processor->remove_attribute('srcset');
                $newAlt = $imageData['alt'] ?? $alt;
                if (!$newAlt) {
                    $newAlt = $this->resolveAlt($alt, $postarr);
                }
                if ($newAlt) {
                    $processor->set_attribute('alt', $newAlt);
                }
                $updated = true;
            }
            $content = $processor->get_updated_html();

            // Clean <source srcset> with external URLs in <picture>
            $proc2 = new \WP_HTML_Tag_Processor($content);
            while ($proc2->next_tag('source')) {
                $srcset = $proc2->get_attribute('srcset');
                if ($srcset && preg_match('/https?:|^\/\//i', $srcset)) {
                    $proc2->remove_attribute('srcset');
                    $updated = true;
                }
            }
            $content = $proc2->get_updated_html();
        } else {
            // Fallback for older WP: regex-based but guarded
            $images = $this->findAllImageUrls($original);
            if (!empty($images)) {
                foreach ($images as $image) {
                    $imageData = $this->importImage($image['url'], $image['alt'] ?? null, $postarr);
                    if ($imageData) {
                        $newUrl = $this->finalizeUrl($imageData['url']);
                        $content = preg_replace('/' . preg_quote($image['url'], '/') . '/', $newUrl, $content);
                        $newAlt = $imageData['alt'] ?? $image['alt'] ?? $this->resolveAlt($image['alt'] ?? null, $postarr);
                        if (!empty($image['alt'])) {
                            $content = preg_replace('/alt=["\']' . preg_quote($image['alt'], '/') . '["\']/', "alt='" . esc_attr($newAlt) . "'", $content);
                        } else {
                            $content = preg_replace('/<img\b(?![^>]*\balt=)([^>]*)>/i', '<img alt="' . esc_attr($newAlt) . '" $1>', $content, 1);
                        }
                        $updated = true;
                    }
                }
            }
        }

        return $updated ? $content : null;
    }

    private function importImage(string $url, ?string $alt, array $postarr)
    {
        if (isset($this->download_cache[$url])) {
            return $this->download_cache[$url];
        }
        $importer = new ImageImporter($url, $alt, $postarr);
        if (!$importer->validate()) {
            return $this->download_cache[$url] = null;
        }
        $image = $importer->save();
        if (is_wp_error($image) || $image === null) {
            return $this->download_cache[$url] = null;
        }
        $image['alt'] = $importer->getAlt();
        return $this->download_cache[$url] = $image;
    }

    private function finalizeUrl(string $importedUrl): string
    {
        $urlParts = parse_url($importedUrl);
        $base_url = ImageImporter::getHostUrl(null, true, true);
        $path = $urlParts['path'] ?? '';
        return ($base_url ? $base_url : '') . $path;
    }

    // Regex-based collector for fallback
    public function findAllImageUrls(string $content): array
    {
        $urls1 = [];
        preg_match_all('/<img[^>]*srcset=["\']([^"\']*)[^"\']*["\'][^>]*>/i', $content, $srcsets, PREG_SET_ORDER);
        if (count($srcsets) > 0) {
            $count = 0;
            foreach ($srcsets as $srcset) {
                preg_match_all('/(https?:)?\/\/[^\s,]+/i', $srcset[1], $srcsetUrls, PREG_SET_ORDER);
                if (count($srcsetUrls) == 0) {
                    continue;
                }
                foreach ($srcsetUrls as $srcsetUrl) {
                    $urls1[$count][] = $srcset[0];
                    $urls1[$count][] = $srcsetUrl[0];
                    $count++;
                }
            }
        }

        preg_match_all('/<img[^>]*src=["\']([^"\']*)[^"\']*["\'][^>]*>/i', $content, $urls, PREG_SET_ORDER);
        $urls = array_merge($urls, $urls1);

        if (count($urls) == 0) {
            return [];
        }
        $images = [];
        foreach ($urls as $index => $url) {
            $images[$index]['alt'] = preg_match('/<img[^>]*alt=["\']([^"\']*)[^"\']*["\'][^>]*>/i', $url[0], $alt) ? $alt[1] : null;
            $images[$index]['url'] = $url[1];
        }
        $unique_array = [];
        foreach (array_unique(array_column($images, 'url')) as $url) {
            // find first matching image entry for url
            foreach ($images as $img) {
                if ($img['url'] === $url) {
                    $unique_array[] = $img;
                    break;
                }
            }
        }
        return $unique_array;
    }

    public function settingPage(): void
    {
        if (isset($_POST['reset']) && check_admin_referer('mcasi_settings') && self::resetOptionsToDefaults()) {
            $message = __('Successfully settings reset to defaults.', 'motucloud-auto-save-images');
        }

        include_once MCASI_DIR . '/src/setting-page.php';
    }

    public function networkSettingPage(): void
    {
        if (!is_multisite()) {
            return;
        }
        if (isset($_POST['submit']) && check_admin_referer('mcasi_network_settings')) {
            $src = isset($_POST['mcasi_network_settings']) && is_array($_POST['mcasi_network_settings']) ? $_POST['mcasi_network_settings'] : [];
            $opts = $this->sanitizeSettings($src);
            $opts['enforce'] = !empty($src['enforce']) ? 1 : 0;
            static::$_network_options = $opts;
            update_site_option(self::WP_SITE_OPTIONS_KEY, $opts);
            $message = __('Network settings saved.', 'motucloud-auto-save-images');
        }
        if (isset($_POST['reset_network']) && check_admin_referer('mcasi_network_settings')) {
            self::resetNetworkOptionsToDefaults();
            $message = __('Network settings reset to defaults.', 'motucloud-auto-save-images');
        }
        include_once MCASI_DIR . '/src/network-setting-page.php';
    }

    private function resolveAlt(?string $currentAlt, array $post): string
    {
        // Delegate to importer-like resolution using patterns
        $tmp = new ImageImporter('', $currentAlt, $post);
        return $tmp->getAlt();
    }

    public function registerSettings(): void
    {
        register_setting('mcasi', self::WP_OPTIONS_KEY, [
            'type' => 'array',
            'sanitize_callback' => [$this, 'sanitizeSettings'],
        ]);
    }

    public function sanitizeSettings($input): array
    {
        $opts = static::getOptions();
        $src = is_array($input) ? $input : [];

        // Text fields (allow empty)
        foreach (['base_url', 'image_name', 'alt_name'] as $field) {
            if (array_key_exists($field, $src)) {
                $val = is_string($src[$field]) ? $src[$field] : '';
                if ($field === 'image_name' || $field === 'alt_name') {
                    $val = $this->replaceDeprecatedPatterns($val);
                }
                $opts[$field] = sanitize_text_field($val);
            }
        }
        // Numeric fields
        foreach (['max_width', 'max_height', 'timeout', 'max_download_mb'] as $numField) {
            if (array_key_exists($numField, $src)) {
                $val = is_numeric($src[$numField]) ? (int)$src[$numField] : '';
                $opts[$numField] = $val;
            }
        }
        // Textarea
        if (array_key_exists('exclude_urls', $src)) {
            $opts['exclude_urls'] = sanitize_textarea_field((string)$src['exclude_urls']);
        }
        // Checkboxes
        $opts['exclude_post_types'] = [];
        if (!empty($src['exclude_post_types']) && is_array($src['exclude_post_types'])) {
            foreach ($src['exclude_post_types'] as $typ) {
                $opts['exclude_post_types'][] = sanitize_text_field($typ);
            }
            $opts['exclude_post_types'] = array_values(array_unique($opts['exclude_post_types']));
        }
        static::$_options = $opts;
        return $opts;
    }
}
