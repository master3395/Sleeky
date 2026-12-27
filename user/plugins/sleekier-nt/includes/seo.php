<?php
if ( !defined( 'YOURLS_ABSPATH' ) ) {
    die();
}

function sleekier_nt_seo_tags( string $title, string $description ): string
{
    $site = rtrim( (string) YOURLS_SITE, '/' );
    $e    = static function ( string $value ): string {
        return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' );
    };
    $desc = $description !== '' ? $description : 'News Targeted URL shortener for social and marketing.';
    $json = [
        '@context' => 'https://schema.org',
        '@graph'   => [
            [
                '@type'       => 'WebSite',
                'name'        => 'News Targeted URL Shortener',
                'url'         => $site . '/',
                'description' => $desc,
                'inLanguage'  => 'en-US',
            ],
            [
                '@type' => 'Organization',
                'name'  => 'News Targeted',
                'url'   => 'https://newstargeted.com/',
                'logo'  => 'https://newstargeted.com/hotlink-ok/logo.png',
            ],
        ],
    ];

    $out  = '<meta name="keywords" content="URL shortener, link shortener, short links, URL shortening service, free URL shortener, link management, News Targeted">' . "\n";
    $out .= '<meta name="author" content="News Targeted">' . "\n";
    $out .= '<meta name="robots" content="index, follow">' . "\n";
    $out .= '<link rel="canonical" href="' . $e( $site . '/' ) . '">' . "\n";
    $out .= '<meta property="og:title" content="' . $e( $title ) . '">' . "\n";
    $out .= '<meta property="og:description" content="' . $e( $desc ) . '">' . "\n";
    $out .= '<meta property="og:type" content="website">' . "\n";
    $out .= '<meta property="og:url" content="' . $e( $site ) . '">' . "\n";
    $out .= '<meta property="og:site_name" content="News Targeted URL Shortener">' . "\n";
    $out .= '<meta property="og:image" content="https://newstargeted.com/hotlink-ok/logo.png">' . "\n";
    $out .= '<meta name="twitter:card" content="summary">' . "\n";
    $out .= '<meta name="twitter:title" content="' . $e( $title ) . '">' . "\n";
    $out .= '<meta name="twitter:description" content="' . $e( $desc ) . '">' . "\n";
    $out .= '<meta name="twitter:image" content="https://newstargeted.com/hotlink-ok/logo.png">' . "\n";
    $out .= '<script type="application/ld+json">' . json_encode( $json, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
    return $out;
}
