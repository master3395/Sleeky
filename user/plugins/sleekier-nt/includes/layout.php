<?php
if ( !defined( 'YOURLS_ABSPATH' ) ) {
    die();
}

function sleekier_nt_footer_extras(): string
{
    $site = rtrim( (string) YOURLS_SITE, '/' );
    $html = '<a href="#" class="cookie-settings-trigger">Cookie settings</a>';
    $logged_in = function_exists( 'upload_user_is_logged_in' ) && upload_user_is_logged_in();
    if ( $logged_in ) {
        $html .= '<a href="' . htmlspecialchars( $site . '/my-uploads', ENT_QUOTES, 'UTF-8' ) . '">My Uploads</a>';
        $html .= '<a href="' . htmlspecialchars( $site . '/account', ENT_QUOTES, 'UTF-8' ) . '">Account</a>';
        $html .= '<a href="' . htmlspecialchars( $site . '/logout', ENT_QUOTES, 'UTF-8' ) . '">Log out</a>';
    } else {
        $html .= '<a href="' . htmlspecialchars( $site . '/login', ENT_QUOTES, 'UTF-8' ) . '">Log in</a>';
        $html .= '<a href="' . htmlspecialchars( $site . '/register', ENT_QUOTES, 'UTF-8' ) . '">Register</a>';
    }
    return $html;
}

function sleekier_nt_cookie_markup(): string
{
    $lang = YOURLS_ABSPATH . '/frontend/modules/php/cookie-consent-language.php';
    $view = YOURLS_ABSPATH . '/frontend/cookie-consent.php';
    if ( !is_file( $view ) ) {
        return '';
    }
    if ( is_file( $lang ) ) {
        require_once $lang;
    }
    ob_start();
    include $view;
    return (string) ob_get_clean();
}

function sleekier_nt_inject_home( string $html ): string
{
    $options = function_exists( 'sleekier_options' ) ? sleekier_options() : [];
    $title   = (string) ( $options['page_title'] ?? 'News Targeted URL Shortener' );
    $desc    = strip_tags( (string) ( $options['description'] ?? '' ) );

    $head = sleekier_nt_seo_tags( $title, $desc );
    $head .= '<link rel="stylesheet" href="' . htmlspecialchars( sleekier_nt_asset( 'overlay.css' ), ENT_QUOTES, 'UTF-8' ) . '">';
    $html = preg_replace( '/<\/head>/i', $head . '</head>', $html, 1 ) ?? $html;

    $password = sleekier_nt_password_html();
    if ( $password !== '' && str_contains( $html, 'id="shorten"' ) ) {
        $html = preg_replace( '/(<form id="shorten"[\s\S]*?)(<\/form>)/', '$1' . $password . '$2', $html, 1 ) ?? $html;
    }

    $upload = sleekier_nt_upload_block();
    if ( $upload !== '' ) {
        $html = preg_replace( '/<\/div>\s*<footer>/', '</div>' . $upload . '<footer>', $html, 1 ) ?? $html;
    }

    $extras = sleekier_nt_footer_extras();
    $html   = preg_replace( '/<\/footer>/', $extras . '</footer>', $html, 1 ) ?? $html;

    $cookies = sleekier_nt_cookie_markup();
    $html    = preg_replace( '/<\/body>/i', $cookies . '</body>', $html, 1 ) ?? $html;

    return $html;
}

function sleekier_nt_css_token( string $value, string $fallback, string $pattern ): string
{
    return preg_match( $pattern, $value ) ? $value : $fallback;
}

function sleekier_nt_theme_head( array $options ): string
{
    $accent  = sleekier_nt_css_token( (string) ( $options['accent'] ?? '' ), '#007bff', '/^#[0-9a-fA-F]{3,8}$/' );
    $bg      = sleekier_nt_css_token( (string) ( $options['home_bg'] ?? '' ), '#007bff', '/^#[0-9a-fA-F]{3,8}$/' );
    $card    = sleekier_nt_css_token( (string) ( $options['home_card'] ?? '' ), '#ffffff', '/^#[0-9a-fA-F]{3,8}$/' );
    $logo    = sleekier_nt_css_token( (string) ( $options['logo_size'] ?? '' ), '96px', '/^\d+px$/' );
    $corners = sleekier_nt_css_token( (string) ( $options['corners'] ?? '' ), '16px', '/^\d+px$/' );
    $font    = sleekier_nt_css_token( (string) ( $options['home_font'] ?? '' ), 'Open Sans', '/^[A-Za-z0-9 ]+$/' );
    $heading = sleekier_nt_css_token( (string) ( $options['heading_font'] ?? '' ), 'Montserrat', '/^[A-Za-z0-9 ]+$/' );
    $image   = (string) ( $options['home_image'] ?? '' );
    $on_card = function_exists( 'sleekier_ink' ) ? sleekier_ink( $card ) : '#000000';
    $on_accent = function_exists( 'sleekier_ink' ) ? sleekier_ink( $accent ) : '#ffffff';
    $on_bg   = $image !== '' ? '#ffffff' : ( function_exists( 'sleekier_ink' ) ? sleekier_ink( $bg ) : '#ffffff' );
    $scheme  = $on_card === '#000000' ? 'light' : 'dark';
    $html    = '';
    if ( function_exists( 'sleekier_font_tags' ) ) {
        $html .= sleekier_font_tags( $font, $heading );
    }
    $html .= '<style>:root{color-scheme:' . $scheme
        . ';--accent:' . $accent
        . ';--on-accent:' . $on_accent
        . ';--bg:' . $bg
        . ';--on-bg:' . $on_bg
        . ';--card:' . $card
        . ';--on-card:' . $on_card
        . ';--logo:' . $logo
        . ';--corners:' . $corners
        . ';--font:\'' . $font . '\''
        . ';--heading-font:\'' . $heading . '\'}</style>';
    return $html;
}

function sleekier_nt_page_start( string $title, string $heading ): void
{
    $options = function_exists( 'sleekier_options' ) ? sleekier_options() : [];
    $logo    = !empty( $options['home_logo'] ) && function_exists( 'sleekier_url' )
        ? sleekier_url( (string) $options['home_logo'] )
        : '/frontend/assets/img/NewsTargeted.png';
    $favicon = !empty( $options['favicon'] ) && function_exists( 'sleekier_url' )
        ? sleekier_url( (string) $options['favicon'] )
        : 'https://newstargeted.com/favicon.ico';
    $home_css = function_exists( 'sleekier_asset' ) ? sleekier_asset( 'home.css' ) : '';
    $site_name = (string) ( $options['site_name'] ?? 'News Targeted' );
    $image = !empty( $options['home_image'] ) && function_exists( 'sleekier_url' )
        ? sleekier_url( (string) $options['home_image'] )
        : '';
    $e = static function ( string $value ): string {
        return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' );
    };
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . $e( $title . ' | News Targeted URL Shortener' ) . '</title>';
    echo sleekier_nt_seo_tags( $title, (string) ( $options['description'] ?? '' ) );
    echo '<link rel="icon" href="' . $e( $favicon ) . '">';
    if ( $home_css !== '' ) {
        echo '<link rel="stylesheet" href="' . $e( $home_css ) . '">';
    }
    echo '<link rel="stylesheet" href="' . $e( sleekier_nt_asset( 'overlay.css' ) ) . '">';
    echo sleekier_nt_theme_head( $options );
    echo '</head><body>';
    if ( $image !== '' ) {
        echo '<img class="background" src="' . $e( $image ) . '" alt="">';
    }
    echo '<main><div class="card nt-page">';
    echo '<a class="logo" href="/"><img src="' . $e( $logo ) . '" alt="' . $e( $site_name ) . '"></a>';
    echo '<h1>' . $e( $heading ) . '</h1>';
}

function sleekier_nt_page_end(): void
{
    $options = function_exists( 'sleekier_options' ) ? sleekier_options() : [];
    echo '</div><footer><span>&copy; ' . date( 'Y' ) . ' ' . htmlspecialchars( (string) ( $options['site_name'] ?? 'News Targeted' ), ENT_QUOTES, 'UTF-8' ) . '</span>';
    if ( function_exists( 'sleekier_footer_links' ) ) {
        foreach ( sleekier_footer_links( $options ) as $pair ) {
            echo '<a href="' . htmlspecialchars( (string) $pair[1], ENT_QUOTES, 'UTF-8' ) . '">' . htmlspecialchars( (string) $pair[0], ENT_QUOTES, 'UTF-8' ) . '</a>';
        }
    }
    echo sleekier_nt_footer_extras();
    echo '</footer></main>';
    echo sleekier_nt_cookie_markup();
    echo '</body></html>';
}
