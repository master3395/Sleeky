<?php
/*
Plugin Name: Sleekier NT Overlay
Plugin URI: https://yourls.newstargeted.com/
Description: News Targeted homepage extras for Sleekier: cookies, legal pages, upload, passwords, SEO tags, and admin plugin search.
Version: 1.0.2
Author: News Targeted
*/

if ( !defined( 'YOURLS_ABSPATH' ) ) {
    die();
}

require_once __DIR__ . '/includes/compat.php';
require_once __DIR__ . '/includes/seo.php';
require_once __DIR__ . '/includes/upload.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/admin-email.php';
require_once __DIR__ . '/includes/admin-search.php';

yourls_add_action( 'plugins_loaded', 'sleekier_nt_boot' );

function sleekier_nt_boot(): void
{
    if ( session_status() !== PHP_SESSION_ACTIVE ) {
        @session_start();
    }
    sleekier_nt_compat_password_hook();
}

/**
 * YOURLS actions pack hook arguments into one array. The upload plugin registers
 * post_add_new_link with 4 accepted args, which fatals on PHP 8.
 */
function sleekier_nt_compat_password_hook(): void
{
    if ( !function_exists( 'upload_password_apply_after_new_link' ) ) {
        return;
    }
    if ( function_exists( 'yourls_remove_action' ) ) {
        yourls_remove_action( 'post_add_new_link', 'upload_password_apply_after_new_link' );
    }
    yourls_add_action( 'post_add_new_link', 'sleekier_nt_password_after_new_link', 10, 1 );
}

function sleekier_nt_password_after_new_link( $args ): void
{
    if ( !is_array( $args ) ) {
        return;
    }
    $url     = $args[0] ?? '';
    $keyword = $args[1] ?? '';
    $title   = $args[2] ?? '';
    $return  = $args[3] ?? [];
    upload_password_apply_after_new_link( $url, $keyword, $title, $return );
    sleekier_nt_ensure_link_password( $keyword, $return );
}

function sleekier_nt_asset( string $file ): string
{
    $path = __DIR__ . '/assets/' . $file;
    $ver  = is_file( $path ) ? (string) filemtime( $path ) : (string) time();
    return yourls_plugin_url( __DIR__ ) . '/assets/' . $file . '?v=' . rawurlencode( $ver );
}

function sleekier_nt_render_home(): void
{
    if ( !function_exists( 'sleekier_home' ) ) {
        yourls_die( 'Activate Sleekier before the News Targeted overlay.', 'Almost there', 503 );
    }

    $upload_post = ( ( $_POST['frontend_upload'] ?? '' ) === '1' );
    if ( $upload_post ) {
        sleekier_nt_handle_upload_post();
        if ( !function_exists( 'sleekier_print_home' ) || !function_exists( 'sleekier_options' ) ) {
            yourls_die( 'Sleekier homepage helpers are missing.', 'Almost there', 503 );
        }
        $options   = sleekier_options();
        $logged_in = function_exists( 'sleekier_is_logged_in' ) ? sleekier_is_logged_in() : false;
        $action    = function_exists( 'sleekier_nonce_action' ) ? sleekier_nonce_action() : '';
        ob_start();
        sleekier_print_home( $options, 'shorten', [], $logged_in, $action );
        echo sleekier_nt_inject_home( (string) ob_get_clean() );
        return;
    }

    ob_start();
    sleekier_home();
    $html = (string) ob_get_clean();
    echo sleekier_nt_inject_home( $html );
}
