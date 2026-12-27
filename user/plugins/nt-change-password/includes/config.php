<?php
if ( !defined( 'YOURLS_ABSPATH' ) ) {
    die();
}

/**
 * Quote a value for a single-quoted PHP string.
 */
function nt_chgpwd_quote( string $value ): string
{
    return "'" . str_replace( [ '\\', "'" ], [ '\\\\', "\\'" ], $value ) . "'";
}

/**
 * Decode a T_CONSTANT_ENCAPSED_STRING token.
 */
function nt_chgpwd_unquote( string $token ): string
{
    if ( $token === '' ) {
        return '';
    }
    $quote = $token[0];
    $inner = substr( $token, 1, -1 );
    if ( $quote === "'" ) {
        return str_replace( [ '\\\\', "\\'" ], [ '\\', "'" ], $inner );
    }
    return stripcslashes( $inner );
}

function nt_chgpwd_is_skipped_token( $token ): bool
{
    if ( !is_array( $token ) ) {
        return false;
    }
    return in_array( $token[0], [ T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ], true );
}

/**
 * Hash a password the way YOURLS 1.10 stores it in config.php.
 * Dollar signs become bangs so PHP does not treat them as variables.
 */
function nt_chgpwd_hash_password( string $plain ): string
{
    if ( $plain === '' ) {
        throw new RuntimeException( 'empty password' );
    }
    if ( function_exists( 'yourls_hash_password' ) ) {
        $stored = (string) yourls_hash_password( $plain );
        if ( str_starts_with( $stored, 'phpass:' ) ) {
            return $stored;
        }
    }
    if ( !function_exists( 'yourls_phpass_hash' ) ) {
        throw new RuntimeException( 'YOURLS hash helper missing' );
    }
    $hash = yourls_phpass_hash( $plain );
    if ( !is_string( $hash ) || $hash === '' ) {
        throw new RuntimeException( 'password hash failed' );
    }
    return 'phpass:' . str_replace( '$', '!', $hash );
}

/**
 * Replace one user's stored password inside $yourls_user_passwords.
 * Commented sample lines and other arrays such as $yourls_user_emails stay unchanged.
 *
 * @return array{ok:bool,source:string,error:string}
 */
function nt_chgpwd_replace_user_hash( string $source, string $user, string $stored ): array
{
    $fail = static function ( string $error ) use ( $source ): array {
        return [ 'ok' => false, 'source' => $source, 'error' => $error ];
    };

    if ( $user === '' || $stored === '' ) {
        return $fail( 'missing user or hash' );
    }
    if ( !str_starts_with( $stored, 'phpass:' ) ) {
        return $fail( 'hash must use the YOURLS phpass prefix' );
    }

    $tokens = token_get_all( $source );
    $count  = count( $tokens );
    $start  = null;

    for ( $i = 0; $i < $count; $i++ ) {
        $token = $tokens[ $i ];
        if ( is_array( $token ) && $token[0] === T_VARIABLE && $token[1] === '$yourls_user_passwords' ) {
            $start = $i;
            break;
        }
    }
    if ( $start === null ) {
        return $fail( 'password list missing in config file' );
    }

    $i = $start + 1;
    while ( $i < $count && nt_chgpwd_is_skipped_token( $tokens[ $i ] ) ) {
        $i++;
    }
    if ( $i >= $count || $tokens[ $i ] !== '=' ) {
        return $fail( 'password list is not a simple assignment' );
    }

    $i++;
    while ( $i < $count && nt_chgpwd_is_skipped_token( $tokens[ $i ] ) ) {
        $i++;
    }
    if ( $i >= $count ) {
        return $fail( 'password list is incomplete' );
    }

    $open = $tokens[ $i ];
    $is_short = ( $open === '[' );
    $is_long  = ( is_array( $open ) && $open[0] === T_ARRAY );
    if ( !$is_short && !$is_long ) {
        return $fail( 'password list is not an array' );
    }
    if ( $is_long ) {
        $i++;
        while ( $i < $count && nt_chgpwd_is_skipped_token( $tokens[ $i ] ) ) {
            $i++;
        }
        if ( $i >= $count || $tokens[ $i ] !== '(' ) {
            return $fail( 'password list is not an array' );
        }
    }

    $depth     = 1;
    $replaced  = 0;
    $expect_key = true;
    $i++;

    for ( ; $i < $count; $i++ ) {
        $token = $tokens[ $i ];
        if ( nt_chgpwd_is_skipped_token( $token ) ) {
            continue;
        }

        if ( $token === '[' || ( is_array( $token ) && $token[0] === T_ARRAY ) ) {
            $depth++;
            continue;
        }
        if ( $token === '(' && $depth > 1 ) {
            $depth++;
            continue;
        }
        if ( $token === ']' || $token === ')' ) {
            $depth--;
            if ( $depth === 0 ) {
                break;
            }
            continue;
        }

        if ( $depth !== 1 ) {
            continue;
        }

        if ( $expect_key && is_array( $token ) && $token[0] === T_CONSTANT_ENCAPSED_STRING ) {
            $key = nt_chgpwd_unquote( $token[1] );
            $j   = $i + 1;
            while ( $j < $count && nt_chgpwd_is_skipped_token( $tokens[ $j ] ) ) {
                $j++;
            }
            if ( $j < $count && is_array( $tokens[ $j ] ) && $tokens[ $j ][0] === T_DOUBLE_ARROW ) {
                if ( $key === $user ) {
                    $k = $j + 1;
                    while ( $k < $count && nt_chgpwd_is_skipped_token( $tokens[ $k ] ) ) {
                        $k++;
                    }
                    if ( $k >= $count || !is_array( $tokens[ $k ] ) || $tokens[ $k ][0] !== T_CONSTANT_ENCAPSED_STRING ) {
                        return $fail( 'user password value is not a quoted string' );
                    }
                    $tokens[ $k ][1] = nt_chgpwd_quote( $stored );
                    $replaced++;
                    $i = $k;
                }
                $expect_key = false;
                continue;
            }
        }

        if ( $token === ',' ) {
            $expect_key = true;
        }
    }

    if ( $replaced !== 1 ) {
        return $fail( $replaced === 0 ? 'Could not find user in config file' : 'user appears more than once in the password list' );
    }

    $out = '';
    foreach ( $tokens as $token ) {
        $out .= is_array( $token ) ? $token[1] : $token;
    }

    return [ 'ok' => true, 'source' => $out, 'error' => '' ];
}

/**
 * Write a new hashed password for the current user. Never logs the password or hash.
 *
 * @return true|string True on success, otherwise a short error.
 */
function nt_chgpwd_write_password( string $user, string $plain )
{
    if ( !defined( 'YOURLS_CONFIGFILE' ) ) {
        return 'config path missing';
    }
    $config_file = YOURLS_CONFIGFILE;
    if ( !is_string( $config_file ) || $config_file === '' ) {
        return 'config path missing';
    }
    if ( !is_readable( $config_file ) ) {
        return 'cannot read file';
    }
    if ( !is_writable( $config_file ) ) {
        return 'cannot write file';
    }

    try {
        $stored = nt_chgpwd_hash_password( $plain );
    } catch ( Throwable $e ) {
        yourls_debug_log( 'Change Password hash failed' );
        return 'could not hash password';
    }

    $lock_path = $config_file . '.nt-chgpwd.lock';
    $lock      = @fopen( $lock_path, 'c+' );
    if ( $lock === false ) {
        return 'cannot lock config file';
    }
    if ( !flock( $lock, LOCK_EX ) ) {
        fclose( $lock );
        return 'cannot lock config file';
    }

    $result = 'could not write file';
    try {
        $source = file_get_contents( $config_file );
        if ( $source === false || $source === '' ) {
            $result = 'could not read file';
        } else {
            $rewritten = nt_chgpwd_replace_user_hash( $source, $user, $stored );
            if ( !$rewritten['ok'] ) {
                $result = $rewritten['error'];
            } else {
                $tmp = $config_file . '.nt-chgpwd.tmp';
                if ( file_put_contents( $tmp, $rewritten['source'], LOCK_EX ) === false ) {
                    @unlink( $tmp );
                    $result = 'could not write file';
                } else {
                    $mode = fileperms( $config_file );
                    if ( $mode !== false ) {
                        @chmod( $tmp, $mode & 0777 );
                    }
                    if ( !@rename( $tmp, $config_file ) ) {
                        @unlink( $tmp );
                        $result = 'could not write file';
                    } else {
                        $verify = file_get_contents( $config_file );
                        $check  = is_string( $verify ) ? nt_chgpwd_replace_user_hash( $verify, $user, $stored ) : [ 'ok' => false, 'source' => '' ];
                        // Rewriting the same hash must find the user and leave the file unchanged.
                        if ( empty( $check['ok'] ) || $check['source'] !== $verify ) {
                            $result = 'config verify failed';
                        } else {
                            $result = true;
                        }
                    }
                }
            }
        }
    } catch ( Throwable $e ) {
        yourls_debug_log( 'Change Password write failed' );
        $result = 'could not write file';
    }

    flock( $lock, LOCK_UN );
    fclose( $lock );
    @unlink( $lock_path );

    return $result;
}
