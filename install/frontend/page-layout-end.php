<?php
if ( !defined( 'YOURLS_ABSPATH' ) ) {
    exit;
}
if ( function_exists( 'sleekier_nt_page_end' ) ) {
    sleekier_nt_page_end();
    return;
}
echo '</body></html>';
