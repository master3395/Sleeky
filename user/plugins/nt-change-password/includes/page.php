<?php
if ( !defined( 'YOURLS_ABSPATH' ) ) {
    die();
}

function nt_chgpwd_die( string $message ): void
{
    $retry = yourls_esc_html( yourls__( 'Retry' ) );
    yourls_die(
        yourls_esc_html( $message ) . '. <a href="' . yourls_esc_attr( yourls_admin_url( 'plugins.php?page=chgpwd_page' ) ) . '">' . $retry . '</a>',
        yourls__( 'Error' ),
        403
    );
}

function nt_chgpwd_require_admin(): void
{
    if ( !yourls_is_private() || !defined( 'YOURLS_USER' ) || (string) YOURLS_USER === '' ) {
        nt_chgpwd_die( yourls__( 'You must be logged in as an admin to change a password' ) );
    }
}

function nt_chgpwd_do_page(): void
{
    nt_chgpwd_require_admin();

    $notice = '';
    if ( ( $_SERVER['REQUEST_METHOD'] ?? '' ) === 'POST' && isset( $_POST['nt_chgpwd_submit'] ) ) {
        yourls_verify_nonce( 'nt_chgpwd', $_POST['nonce'] ?? '' );

        $current = (string) ( $_POST['cur_pwd'] ?? '' );
        $new1    = (string) ( $_POST['new_pwd1'] ?? '' );
        $new2    = (string) ( $_POST['new_pwd2'] ?? '' );

        if ( $current === '' || yourls_check_password_hash( YOURLS_USER, $current ) === false ) {
            nt_chgpwd_die( yourls__( 'Current password is invalid' ) );
        }
        if ( $new1 === '' ) {
            nt_chgpwd_die( yourls__( 'You did not enter a password' ) );
        }
        if ( strlen( $new1 ) < 8 ) {
            nt_chgpwd_die( yourls__( 'New password must be at least 8 characters' ) );
        }
        if ( $new1 !== $new2 ) {
            nt_chgpwd_die( yourls__( 'New passwords do not match' ) );
        }
        if ( hash_equals( $current, $new1 ) ) {
            nt_chgpwd_die( yourls__( 'New password must be different from the current password' ) );
        }

        $update = nt_chgpwd_write_password( (string) YOURLS_USER, $new1 );
        // Drop secrets from request memory as soon as the write finishes.
        $_POST['cur_pwd'] = $_POST['new_pwd1'] = $_POST['new_pwd2'] = '';
        $current = $new1 = $new2 = '';

        if ( $update !== true ) {
            nt_chgpwd_die( yourls__( 'Could not update password' ) . ': ' . (string) $update );
        }
        $notice = yourls_notice_box( yourls__( 'Password updated. Use the new password the next time you sign in.' ) );
    }

    $nonce = yourls_create_nonce( 'nt_chgpwd' );
    $e     = 'yourls_esc_html';
    echo $notice;
    ?>
    <h2><?= $e( yourls__( 'Change your password' ) ) ?></h2>
    <p><?= $e( yourls__( 'Update the password for the signed-in admin user. The new password is hashed before it is stored.' ) ) ?></p>
    <form method="post" action="<?= yourls_esc_attr( yourls_admin_url( 'plugins.php?page=chgpwd_page' ) ) ?>" autocomplete="off">
        <input type="hidden" name="nonce" value="<?= yourls_esc_attr( $nonce ) ?>">
        <p><label for="cur_pwd"><?= $e( yourls__( 'Current password' ) ) ?></label><br>
            <input type="password" id="cur_pwd" name="cur_pwd" value="" class="text" autocomplete="current-password" required></p>
        <p><label for="new_pwd1"><?= $e( yourls__( 'New password' ) ) ?></label><br>
            <input type="password" id="new_pwd1" name="new_pwd1" value="" class="text" autocomplete="new-password" required minlength="8"></p>
        <p><label for="new_pwd2"><?= $e( yourls__( 'Confirm new password' ) ) ?></label><br>
            <input type="password" id="new_pwd2" name="new_pwd2" value="" class="text" autocomplete="new-password" required minlength="8"></p>
        <p><input type="submit" name="nt_chgpwd_submit" value="<?= yourls_esc_attr( yourls__( 'Update password' ) ) ?>" class="button"></p>
    </form>
    <?php
}
