<?php
/*
Plugin Name: Change Password
Plugin URI: https://github.com/master3395/Sleeky
Description: Change the signed-in YOURLS admin password from the Sleekier admin. Stores a YOURLS phpass hash and ignores commented sample users in config.php.
Version: 2.0.0
Author: master3395
Author URI: https://github.com/master3395
*/

if ( !defined( 'YOURLS_ABSPATH' ) ) {
    die();
}

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/page.php';

yourls_add_action( 'plugins_loaded', 'nt_chgpwd_add_page' );
function nt_chgpwd_add_page(): void
{
    yourls_register_plugin_page( 'chgpwd_page', 'Change Password', 'nt_chgpwd_do_page' );
}
