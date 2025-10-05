<?php
if (!defined('ABSPATH')) exit();

if (! function_exists('wp_basename')) {
    function wp_basename( $path, $suffix = '' ) {
        return urldecode( basename( str_replace( array( '%2F', '%5C' ), '/', urlencode( $path ) ), $suffix ) );
    }
}

if (! function_exists('wp_get_image_mime')) {
    function wp_get_image_mime( $file ) {
        try {
            if ( is_callable( 'exif_imagetype' ) ) {
                $imagetype = exif_imagetype( $file );
                $mime      = ( $imagetype ) ? image_type_to_mime_type( $imagetype ) : false;
            } elseif ( function_exists( 'getimagesize' ) ) {
                $imagesize = getimagesize( $file );
                $mime      = ( isset( $imagesize['mime'] ) ) ? $imagesize['mime'] : false;
            } else {
                $mime = false;
            }
        } catch ( \Exception $e ) {
            $mime = false;
        }
        return $mime;
    }
}

if (! function_exists('wp_image_editor_supports')) {
    function wp_image_editor_supports($args = array()) {
        return true;
    }
}
