<?php
/*
Plugin Name: MotuCloud Auto Save Images
Plugin URI: https://MotuCloud.com
Description: Automatically detect external images in content, import them to the WordPress uploads and media library, and replace URLs.
Version: 4.0.0
Author: MotuCloud
Author URI: https://MotuCloud.com
Text Domain: motucloud-auto-save-images
Domain Path: /languages
License: GPLv2 or later
*/

if (!defined('ABSPATH')) exit;

define('MCASI_DIR', __DIR__);
define('MCASI_VERSION', '4.0.0');

require_once MCASI_DIR . '/src/functions.php';
require_once MCASI_DIR . '/src/ImageImporter.php';
require_once MCASI_DIR . '/src/Plugin.php';

if (defined('WP_CLI') && WP_CLI) {
    $cli_file = MCASI_DIR . '/src/CLI.php';
    if (file_exists($cli_file)) {
        require_once $cli_file;
    }
}

$mcasi_plugin = new \MotuCloud\AutoSave\Plugin();
$mcasi_plugin->run();
