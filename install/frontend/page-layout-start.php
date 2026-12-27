<?php
if ( !defined( 'YOURLS_ABSPATH' ) ) {
    exit;
}
if ( !isset( $pageTitle ) ) {
    $pageTitle = 'News Targeted URL Shortener';
}
if ( !isset( $pageHeading ) ) {
    $pageHeading = $pageTitle;
}
if ( function_exists( 'sleekier_nt_page_start' ) ) {
    sleekier_nt_page_start( (string) $pageTitle, (string) $pageHeading );
    return;
}
echo '<!DOCTYPE html><html><head><title>' . htmlspecialchars( (string) $pageTitle, ENT_QUOTES, 'UTF-8' ) . '</title></head><body>';
echo '<h1>' . htmlspecialchars( (string) $pageHeading, ENT_QUOTES, 'UTF-8' ) . '</h1>';
