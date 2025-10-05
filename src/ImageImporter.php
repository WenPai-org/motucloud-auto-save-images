<?php
namespace MotuCloud\AutoSave;

if (!defined('ABSPATH')) exit;

class ImageImporter
{
    public array $post;
    public string $url;
    public ?string $alt;

    private ?array $_uploadDir = null;

    public function __construct(string $url, ?string $alt, array $post)
    {
        $this->post = $post;
        $this->url = $url;
        $this->alt = $alt;
    }

    /**
     * Return host of url
     */
    public static function getHostUrl(?string $url = null, bool $scheme = false, bool $www = false): ?string
    {
        $url = $url ?: Plugin::getOption('base_url');
        $urlParts = @parse_url($url);
        if (!is_array($urlParts) || !array_key_exists('host', $urlParts)) {
            return null;
        }
        $host = array_key_exists('port', $urlParts) ? $urlParts['host'] . ':' . $urlParts['port'] : $urlParts['host'];
        if (!$www) {
            $withoutWww = preg_split('/^(www(2|3)?\.)/i', $host, -1, PREG_SPLIT_NO_EMPTY);
            $host = is_array($withoutWww) && array_key_exists(0, $withoutWww) ? $withoutWww[0] : $host;
        }
        return $scheme && array_key_exists('scheme', $urlParts) ? $urlParts['scheme'] . '://' . $host : $host;
    }

    /**
     * Check url is allowed to upload or not
     */
    public function validate(): bool
    {
        $url = self::getHostUrl($this->url);
        $site_url = self::getHostUrl() === null ? self::getHostUrl(site_url('url')) : self::getHostUrl();
        if ($url === $site_url || !$url) {
            return false;
        }
        if ($urls = Plugin::getOption('exclude_urls')) {
            $exclude_urls = explode("\n", $urls);
            foreach ($exclude_urls as $exclude_url) {
                if ($url === self::getHostUrl(trim($exclude_url))) {
                    return false;
                }
            }
        }
        return true;
    }

    protected function getFilename(): string
    {
        $filename = trim($this->resolvePattern(Plugin::getOption('image_name', '%filename%')));
        return sanitize_file_name($filename ?: uniqid('img_', false));
    }

    protected function getOriginalFilename(): ?string
    {
        $urlParts = @pathinfo($this->url);
        if (!is_array($urlParts) || !isset($urlParts['filename'])) {
            return null;
        }
        return sanitize_file_name($urlParts['filename']);
    }

    protected function getUploadDir(string $field): ?string
    {
        if ($this->_uploadDir === null) {
            $time = null;
            $post_date_gmt = $this->post['post_date_gmt'] ?? null;
            if ($post_date_gmt && $post_date_gmt !== '0000-00-00 00:00:00') {
                $local = get_date_from_gmt($post_date_gmt);
                $time = $local ?: null;
            } elseif (!empty($this->post['post_date'])) {
                $time = $this->post['post_date'];
            }
            $this->_uploadDir = wp_upload_dir($time);
        }
        return (is_array($this->_uploadDir) && array_key_exists($field, $this->_uploadDir)) ? $this->_uploadDir[$field] : null;
    }

    public function getAlt(): string
    {
        return $this->resolvePattern(Plugin::getOption('alt_name'));
    }

    public function resolvePattern(string $pattern): string
    {
        preg_match_all('/%[^%]*%/', $pattern, $rules);
        $post_date_gmt = $this->post['post_date_gmt'] ?? current_time('mysql', true);
        $patterns = [
            '%filename%' => $this->getOriginalFilename(),
            '%image_alt%' => $this->alt,
            '%date%' => date('Y-m-j'), // deprecated
            '%today_date%' => date('Y-m-j'),
            '%year%' => date('Y'),
            '%month%' => date('m'),
            '%day%' => date('j'), // deprecated
            '%today_day%' => date('j'),
            '%post_date%' => date('Y-m-j', strtotime($post_date_gmt)),
            '%post_year%' => date('Y', strtotime($post_date_gmt)),
            '%post_month%' => date('m', strtotime($post_date_gmt)),
            '%post_day%' => date('j', strtotime($post_date_gmt)),
            '%url%' => self::getHostUrl(get_bloginfo('url')),
            '%random%' => uniqid('img_', false),
            '%timestamp%' => time(),
            '%post_id%' => $this->post['ID'] ?? 0,
            '%postname%' => $this->post['post_name'] ?? '',
        ];
        if (!empty($rules[0])) {
            foreach ($rules[0] as $rule) {
                $pattern = preg_replace("/" . preg_quote($rule, '/') . "/", array_key_exists($rule, $patterns) ? (string)$patterns[$rule] : $rule, $pattern);
            }
        }
        return $pattern;
    }

    public function save()
    {
        $download = $this->downloadImage($this->url);
        if (is_wp_error($download) || $download === null) {
            return $download;
        }
        $image = $download;

        // Attach one attachment only (original file)
        $attach_id = $this->attachImage($image);
        if ($attach_id) {
            if (!function_exists('wp_generate_attachment_metadata')) {
                include_once ABSPATH . 'wp-admin/includes/image.php';
            }
            $attach_data = wp_generate_attachment_metadata($attach_id, $image['path']);
            wp_update_attachment_metadata($attach_id, $attach_data);
        }

        // Optional resize for content use, without adding new attachment
        if ($this->isNeedToResize()) {
            $resized = $this->resizeImage($image);
            if ($resized) {
                $image['url'] = $resized['url'];
                $image['path'] = $resized['path'];
            }
        }

        return $image;
    }

    public function downloadImage(string $url)
    {
        $url = self::normalizeUrl($url);
        $timeout = (int) Plugin::getOption('timeout', 15);
        $max_mb = (int) Plugin::getOption('max_download_mb', 10);
        $max_bytes = max(1, $max_mb) * 1024 * 1024;

        $tmp = function_exists('wp_tempnam') ? wp_tempnam($url) : tempnam(sys_get_temp_dir(), 'MCASI');
        if (!$tmp) {
            return new \WP_Error('mcasi_tmp_fail', 'MCASI: Could not create temporary file.');
        }

        $args = [
            'timeout' => $timeout,
            'redirection' => 3,
            'sslverify' => true,
            'user-agent' => 'MotuCloud-Auto-Save-Images/' . MCASI_VERSION . '; ' . home_url('/'),
            'stream' => true,
            'filename' => $tmp,
            'headers' => [
                'Accept' => 'image/*,*/*;q=0.8',
            ],
        ];

        $response = wp_remote_get($url, $args);
        if (is_wp_error($response)) {
            @unlink($tmp);
            return $response;
        }
        $code = wp_remote_retrieve_response_code($response);
        if ((int)$code !== 200) {
            @unlink($tmp);
            return new \WP_Error('mcasi_download_failed', 'MCASI: Image file bad response.');
        }

        // Enforce max size
        if (file_exists($tmp) && filesize($tmp) > $max_bytes) {
            @unlink($tmp);
            return new \WP_Error('mcasi_file_too_large', 'MCASI: Image exceeds maximum allowed size.');
        }

        $mime = wp_get_image_mime($tmp);
        if ($mime === false || strpos($mime, 'image/') !== 0) {
            @unlink($tmp);
            return new \WP_Error('mcasi_invalid_file', 'MCASI: File type is not image.');
        }

        $ext = self::getExtension($mime);
        if (!$ext) {
            @unlink($tmp);
            return new \WP_Error('mcasi_unknown_ext', 'MCASI: Unsupported image mime type.');
        }

        $image = [];
        $image['mime_type'] = $mime;
        $image['ext'] = $ext;
        $image['filename'] = $this->getFilename() . '.' . $image['ext'];
        $image['base_path'] = rtrim((string)$this->getUploadDir('path'), DIRECTORY_SEPARATOR);
        $image['base_url'] = rtrim((string)$this->getUploadDir('url'), '/');
        $image['path'] = $image['base_path'] . DIRECTORY_SEPARATOR . $image['filename'];
        $image['url'] = $image['base_url'] . '/' . $image['filename'];

        // Avoid duplicates by content hash
        $c = 1;
        $target = $image['path'];
        while (is_file($target)) {
            if (sha1_file($tmp) === sha1_file($target)) {
                // same file exists, reuse existing URL
                @unlink($tmp);
                $image['path'] = $target;
                $image['url'] = $image['base_url'] . '/' . basename($target);
                return $image;
            }
            $target = $image['base_path'] . DIRECTORY_SEPARATOR . $c . '_' . $image['filename'];
            $c++;
        }

        // Move temp to final location
        if (!@rename($tmp, $target)) {
            if (!@copy($tmp, $target)) {
                @unlink($tmp);
                return new \WP_Error('mcasi_image_save_failed', 'MCASI: Image save to upload dir failed.');
            }
            @unlink($tmp);
        }
        $image['path'] = $target;
        $image['url'] = $image['base_url'] . '/' . basename($target);

        return $image;
    }

    public function attachImage(array $image)
    {
        $attachment = [
            'guid' => $image['url'],
            'post_mime_type' => $image['mime_type'],
            'post_title' => $this->alt ?: preg_replace('/\.[^.]+$/', '', $image['filename']),
            'post_content' => '',
            'post_status' => 'inherit'
        ];
        return wp_insert_attachment($attachment, $image['path'], $this->post['ID'] ?? 0);
    }

    public function resizeImage(array $image)
    {
        $width = Plugin::getOption('max_width');
        $height = Plugin::getOption('max_height');
        if (!$width && !$height) {
            return false;
        }
        if (!function_exists('image_make_intermediate_size')) {
            return false;
        }
        $res = image_make_intermediate_size($image['path'], $width ?: 0, $height ?: 0);
        if (!$res) {
            return false;
        }
        return [
            'url' => $image['base_url'] . '/' . urldecode($res['file']),
            'path' => $image['base_path'] . DIRECTORY_SEPARATOR . urldecode($res['file']),
        ];
    }

    public function isNeedToResize(): bool
    {
        return (bool) (Plugin::getOption('max_width') || Plugin::getOption('max_height'));
    }

    public static function getExtension(string $mime): ?string
    {
        $mimes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/gif'  => 'gif',
            'image/bmp'  => 'bmp',
            'image/tiff' => 'tif',
            'image/webp' => 'webp',
            // Do not allow svg by default for security reasons
        ];
        return array_key_exists($mime, $mimes) ? $mimes[$mime] : null;
    }

    public static function normalizeUrl(string $url): string
    {
        if (preg_match('/^\/\/.*$/', $url)) {
            return 'https:' . $url;
        }
        return $url;
    }
}
