<?php
if ( !defined( 'YOURLS_ABSPATH' ) ) {
    die();
}

yourls_add_action( 'html_head', 'sleekier_nt_admin_email_meta' );
yourls_add_action( 'html_footer', 'sleekier_nt_admin_email_footer' );

function sleekier_nt_current_admin_email(): string
{
    if ( !defined( 'YOURLS_USER' ) ) {
        return '';
    }
    global $yourls_user_emails;
    $user = (string) YOURLS_USER;
    if ( isset( $yourls_user_emails[ $user ] ) && is_string( $yourls_user_emails[ $user ] ) ) {
        $email = trim( $yourls_user_emails[ $user ] );
        return filter_var( $email, FILTER_VALIDATE_EMAIL ) ? $email : '';
    }
    return '';
}

function sleekier_nt_admin_email_meta(): void
{
    if ( !yourls_is_admin() ) {
        return;
    }
    $email = sleekier_nt_current_admin_email();
    if ( $email === '' ) {
        return;
    }
    echo '<meta name="sleekier_nt_admin_email" content="' . htmlspecialchars( $email, ENT_QUOTES, 'UTF-8' ) . '">' . "\n";
}

function sleekier_nt_admin_email_footer(): void
{
    if ( !yourls_is_admin() ) {
        return;
    }
    echo '<script src="' . htmlspecialchars( sleekier_nt_asset( 'admin-email.js' ), ENT_QUOTES, 'UTF-8' ) . '" defer></script>' . "\n";
}
