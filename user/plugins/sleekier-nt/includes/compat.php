<?php
if ( !defined( 'YOURLS_ABSPATH' ) ) {
    die();
}

/**
 * YOURLS 1.10.4 does not ship helpers that Sleekier 3.1.0 uses.
 * Keep production core on 1.10.4 and provide the 1.10.5+ functions when missing.
 */
if ( !function_exists( 'yourls_get_flood_delay' ) ) {
    function yourls_get_flood_delay(): int
    {
        $delay = defined( 'YOURLS_FLOOD_DELAY_SECONDS' ) ? (int) YOURLS_FLOOD_DELAY_SECONDS : 15;
        return (int) yourls_apply_filter( 'get_flood_delay', $delay );
    }
}

if ( !function_exists( 'yourls_esc_html_with_whitelist' ) ) {
    function yourls_esc_html_with_whitelist( string $string, array $allowed = [] ): string
    {
        $string = yourls_esc_html( $string );
        if ( empty( $allowed ) ) {
            return $string;
        }

        $allowed = yourls_kses_array_lc( $allowed );

        $restored = preg_replace_callback(
            '/&lt;(\/?)([\w]+)(.*?)&gt;/',
            static function ( array $m ) use ( $allowed ): string {
                $closing = $m[1];
                $tag     = strtolower( $m[2] );
                $raw     = $m[3];

                if ( !isset( $allowed[ $tag ] ) ) {
                    return $m[0];
                }

                if ( $closing === '/' ) {
                    return "</$tag>";
                }

                $attrs         = '';
                $allowed_attrs = $allowed[ $tag ];

                if ( !empty( $allowed_attrs ) && $raw !== '' ) {
                    preg_match_all(
                        '/\s+([\w-]+)=(?:&quot;(.*?)&quot;|&#039;(.*?)&#039;)/',
                        $raw,
                        $matches,
                        PREG_SET_ORDER
                    );

                    foreach ( $matches as $match ) {
                        $name  = strtolower( $match[1] );
                        $value = ( $match[2] ?? '' ) !== '' ? $match[2] : ( $match[3] ?? '' );

                        if ( empty( $allowed_attrs[ $name ] ) ) {
                            continue;
                        }

                        $value = html_entity_decode( $value, ENT_QUOTES, 'UTF-8' );
                        if ( function_exists( 'yourls_kses_no_null' ) ) {
                            $value = yourls_kses_no_null( $value );
                        }

                        if ( $name === 'href' || $name === 'src' ) {
                            $value = yourls_sanitize_url( $value );
                        }

                        $value  = yourls_esc_attr( $value );
                        $attrs .= " $name=\"$value\"";
                    }
                }

                return "<$tag$attrs>";
            },
            $string
        );

        return is_string( $restored ) ? $restored : $string;
    }
}
