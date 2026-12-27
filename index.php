<?php
/**
 * Sleekier homepage with the News Targeted overlay.
 */

require_once __DIR__ . '/includes/load-yourls.php';

if ( function_exists( 'sleekier_nt_render_home' ) ) {
    sleekier_nt_render_home();
} elseif ( function_exists( 'sleekier_home' ) ) {
    sleekier_home();
} else {
    yourls_die( 'Activate the Sleekier plugin in the YOURLS admin to use this homepage.', 'Almost there', 503 );
}
