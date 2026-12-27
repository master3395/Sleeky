<?php
if ( !defined( 'YOURLS_ABSPATH' ) ) {
    die();
}

yourls_add_action( 'html_head', 'sleekier_nt_admin_search_head' );
yourls_add_action( 'html_footer', 'sleekier_nt_admin_search_footer' );

function sleekier_nt_admin_search_allowed(): bool
{
    if ( !function_exists( 'yourls_is_admin' ) || !yourls_is_admin() ) {
        return false;
    }
    if ( function_exists( 'sleekier_is_themed' ) && !sleekier_is_themed() ) {
        return false;
    }
    if ( yourls_is_private() && !( defined( 'YOURLS_USER' ) && (string) YOURLS_USER !== '' ) ) {
        return false;
    }
    return true;
}

/**
 * Catalog of installed plugins for the admin sidebar search.
 * Includes inactive plugins, which have no sidebar page of their own.
 *
 * @return list<array{name:string,folder:string,active:bool,description:string,pages:list<array{title:string,url:string}>}>
 */
function sleekier_nt_plugin_search_catalog(): array
{
    $pages_by_plugin = [];
    if ( function_exists( 'yourls_get_db' ) ) {
        try {
            foreach ( yourls_get_db( 'read-nt_plugin_search' )->get_plugin_pages() as $plugin => $page ) {
                $folder = strtok( (string) $plugin, '/' ) ?: (string) $plugin;
                $slug   = (string) ( $page['slug'] ?? '' );
                $title  = (string) ( $page['title'] ?? '' );
                if ( $slug === '' ) {
                    continue;
                }
                $pages_by_plugin[ $folder ][] = [
                    'title' => $title !== '' ? $title : $slug,
                    'url'   => yourls_admin_url( 'plugins.php?page=' . rawurlencode( $slug ) ),
                ];
            }
        } catch ( Throwable $e ) {
            $pages_by_plugin = [];
        }
    }

    $manage = yourls_admin_url( 'plugins.php' );
    $out    = [];
    foreach ( yourls_get_plugins() as $file => $meta ) {
        $folder = strtok( (string) $file, '/' ) ?: (string) $file;
        $name   = '';
        $desc   = '';
        if ( is_array( $meta ) ) {
            $name = (string) ( $meta['Plugin Name'] ?? $meta['Name'] ?? '' );
            $desc = (string) ( $meta['Description'] ?? '' );
        }
        if ( $name === '' ) {
            $name = $folder;
        }
        $active = function_exists( 'yourls_is_active_plugin' ) && yourls_is_active_plugin( $file );
        $pages  = $pages_by_plugin[ $folder ] ?? [];
        if ( !$active || $pages === [] ) {
            $pages[] = [
                'title' => $active ? $name : ( $name . ' (inactive)' ),
                'url'   => $manage,
            ];
        }
        $out[] = [
            'name'        => $name,
            'folder'      => $folder,
            'active'      => $active,
            'description' => $desc,
            'pages'       => $pages,
        ];
    }

    usort(
        $out,
        static function ( array $a, array $b ): int {
            return strcasecmp( $a['name'], $b['name'] );
        }
    );

    return $out;
}

function sleekier_nt_admin_search_head(): void
{
    if ( !sleekier_nt_admin_search_allowed() ) {
        return;
    }
    $css = sleekier_nt_asset( 'admin-search.css' );
    echo '<link rel="stylesheet" href="' . yourls_esc_attr( $css ) . '">' . "\n";
}

function sleekier_nt_admin_search_footer(): void
{
    if ( !sleekier_nt_admin_search_allowed() ) {
        return;
    }

    $catalog = sleekier_nt_plugin_search_catalog();
    $texts   = [
        'placeholder' => 'Search plugins',
        'active'      => 'Active',
        'inactive'    => 'Inactive',
        'nothing'     => 'No plugins found.',
        'manage'      => 'Manage Plugins',
    ];
    echo '<script>window.sleekierNtPluginSearch = ' . json_encode(
        [ 'plugins' => $catalog, 'texts' => $texts ],
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
    ) . ';</script>' . "\n";
    echo '<script src="' . yourls_esc_attr( sleekier_nt_asset( 'admin-search.js' ) ) . '" defer></script>' . "\n";
}
