<?php
if ( !defined( 'YOURLS_ABSPATH' ) ) {
    die();
}

function sleekier_nt_upload_settings(): array
{
    $defaults = [
        'frontend_upload_enabled' => 'no',
        'frontend_max_file_size'  => '5',
        'frontend_allowed_types'  => 'jpg,jpeg,png,gif,pdf,txt',
    ];
    if ( function_exists( 'upload_get_settings' ) ) {
        $settings = upload_get_settings();
        if ( is_array( $settings ) ) {
            return $settings + $defaults;
        }
    }
    return $defaults;
}

function sleekier_nt_handle_upload_post(): void
{
    if ( ( $_POST['frontend_upload'] ?? '' ) !== '1' ) {
        return;
    }
    if ( !function_exists( 'upload_handle_frontend_upload' ) ) {
        $_SESSION['upload_error'] = 'Upload service is not available.';
        return;
    }
    upload_handle_frontend_upload();
}

function sleekier_nt_ensure_link_password( $keyword, $return ): void
{
    if ( !is_array( $return ) || ( $return['status'] ?? '' ) !== 'success' ) {
        return;
    }
    $pw = isset( $_POST['upload_password'] ) ? trim( (string) $_POST['upload_password'] ) : '';
    if ( $pw === '' || !function_exists( 'upload_password_set' ) ) {
        return;
    }
    $kw = '';
    if ( !empty( $return['url']['keyword'] ) ) {
        $kw = (string) $return['url']['keyword'];
    } elseif ( is_string( $keyword ) ) {
        $kw = $keyword;
    }
    if ( $kw === '' ) {
        return;
    }
    if ( function_exists( 'upload_password_has' ) && upload_password_has( $kw ) ) {
        return;
    }

    global $ydb;
    $table = YOURLS_DB_PREFIX . 'uploads';
    try {
        $existing = $ydb->fetchOne( "SELECT id FROM `$table` WHERE short_url = :k LIMIT 1", [ 'k' => $kw ] );
        if ( !$existing ) {
            $ydb->perform(
                "INSERT INTO `$table` (short_url, original_name, file_path, file_size, mime_type, upload_date, download_count, storage_location)
                 VALUES (:short_url, :original_name, :file_path, :file_size, :mime_type, :upload_date, :download_count, :storage_location)",
                [
                    'short_url'         => $kw,
                    'original_name'     => 'Password protected link',
                    'file_path'         => '',
                    'file_size'         => 0,
                    'mime_type'         => 'text/plain',
                    'upload_date'       => date( 'Y-m-d H:i:s' ),
                    'download_count'    => 0,
                    'storage_location'  => 'link-password',
                ]
            );
        }
        upload_password_set( $kw, $pw );
    } catch ( Exception $e ) {
        error_log( 'Sleekier NT password stub failed' );
    }
}

function sleekier_nt_password_html(): string
{
    if ( !function_exists( 'upload_render_frontend_shorten_password_html' ) ) {
        return '';
    }
    return '<div class="nt-extra">' . upload_render_frontend_shorten_password_html() . '</div>';
}

function sleekier_nt_upload_block(): string
{
    $settings = sleekier_nt_upload_settings();
    if ( ( $settings['frontend_upload_enabled'] ?? 'no' ) !== 'yes' ) {
        return '';
    }

    $max   = htmlspecialchars( (string) ( $settings['frontend_max_file_size'] ?? '5' ), ENT_QUOTES, 'UTF-8' );
    $types = htmlspecialchars( strtoupper( str_replace( ',', ', ', (string) ( $settings['frontend_allowed_types'] ?? '' ) ) ), ENT_QUOTES, 'UTF-8' );
    $accept = '.' . str_replace( ',', ',.', htmlspecialchars( (string) ( $settings['frontend_allowed_types'] ?? '' ), ENT_QUOTES, 'UTF-8' ) );
    $advanced = function_exists( 'upload_render_frontend_upload_advanced_html' )
        ? upload_render_frontend_upload_advanced_html()
        : '';

    $html  = '<section class="nt-upload card">';
    $html .= '<h2>Upload and Shorten File</h2>';
    $html .= '<p>Upload a file and get a short URL to share it.</p>';
    $html .= '<p class="nt-muted">Max file size: ' . $max . ' MB. Allowed types: ' . $types . '.</p>';
    $html .= sleekier_nt_upload_messages();
    $html .= '<form method="post" enctype="multipart/form-data">';
    $html .= '<input type="hidden" name="frontend_upload" value="1">';
    $html .= '<input type="file" name="upload_file" accept="' . $accept . '" required>';
    if ( $advanced !== '' ) {
        $html .= '<details><summary>Advanced upload options</summary>' . $advanced . '</details>';
    }
    $html .= '<button type="submit">Upload and Shorten</button>';
    $html .= '</form></section>';
    return $html;
}

function sleekier_nt_upload_messages(): string
{
    $html = '';
    if ( !empty( $_SESSION['upload_success'] ) && is_array( $_SESSION['upload_success'] ) ) {
        $success = $_SESSION['upload_success'];
        $name    = htmlspecialchars( (string) ( $success['file_name'] ?? '' ), ENT_QUOTES, 'UTF-8' );
        $size    = function_exists( 'upload_format_file_size' ) ? upload_format_file_size( $success['file_size'] ?? 0 ) : '';
        $short   = rtrim( (string) YOURLS_SITE, '/' ) . '/' . rawurlencode( (string) ( $success['short_url'] ?? '' ) );
        $html   .= '<div class="nt-ok"><strong>Upload successful.</strong> ' . $name . ' ' . htmlspecialchars( (string) $size, ENT_QUOTES, 'UTF-8' );
        $html   .= '<br><a href="' . htmlspecialchars( $short, ENT_QUOTES, 'UTF-8' ) . '">' . htmlspecialchars( $short, ENT_QUOTES, 'UTF-8' ) . '</a></div>';
        unset( $_SESSION['upload_success'] );
    }
    if ( !empty( $_SESSION['upload_error'] ) ) {
        $html .= '<div class="nt-err">' . htmlspecialchars( (string) $_SESSION['upload_error'], ENT_QUOTES, 'UTF-8' ) . '</div>';
        unset( $_SESSION['upload_error'] );
    }
    return $html;
}
