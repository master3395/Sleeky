<?php
declare(strict_types=1);

/**
 * Offline tests for the Change Password config rewriter.
 * Uses fake hashes only. Does not read live config.php.
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

if (!defined('YOURLS_ABSPATH')) {
    define('YOURLS_ABSPATH', sys_get_temp_dir() . '/');
}

require dirname(__DIR__) . '/user/plugins/nt-change-password/includes/config.php';

$failed = 0;
$passed = 0;

function nt_test_assert(bool $ok, string $label): void
{
    global $failed, $passed;
    if ($ok) {
        $passed++;
        echo "PASS $label\n";
        return;
    }
    $failed++;
    echo "FAIL $label\n";
}

$sample = <<<'PHP'
<?php
$yourls_user_passwords = [
	'admin' => 'phpass:!2y!10!abcdefghijklmnopqrstuvABCDEFGHIJKLMNOPQRSTUV12' /* Password encrypted by YOURLS */ ,
	'other' => 'phpass:!2y!10!zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz',
	// You can have one or more 'login'=>'password' lines
];
// 	'admin' => 'commented-sample',
$yourls_user_emails = [
	'admin' => 'admin@example.com',
];
PHP;

$new_hash = 'phpass:!2y!10!NEWNEWNEWNEWNEWNEWNEWNEWNEWNEWNEWNEWNEWNEWNEW12';
$result = nt_chgpwd_replace_user_hash($sample, 'admin', $new_hash);
nt_test_assert($result['ok'] === true, 'rewrite finds uncommented admin');
nt_test_assert(str_contains($result['source'], nt_chgpwd_quote($new_hash)), 'stores new phpass hash');
nt_test_assert(substr_count($result['source'], $new_hash) === 1, 'hash written once');
nt_test_assert((bool) preg_match("/\/\/\\s*'admin'\\s*=>\\s*'commented-sample'/", $result['source']), 'commented admin sample stays');
nt_test_assert(str_contains($result['source'], "'other' => 'phpass:!2y!10!zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz'"), 'other user unchanged');
nt_test_assert(str_contains($result['source'], "'admin' => 'admin@example.com'"), 'email array unchanged');
nt_test_assert(!str_contains($result['source'], 'phpass:!2y!10!abcdefghijklmnopqrstuvABCDEFGHIJKLMNOPQRSTUV12'), 'old admin hash gone');

$quoted = nt_chgpwd_quote("a'b\\c");
nt_test_assert($quoted === "'a\\'b\\\\c'", 'quotes password for PHP single quotes');
nt_test_assert(nt_chgpwd_unquote($quoted) === "a'b\\c", 'unquote roundtrip');

$missing = nt_chgpwd_replace_user_hash($sample, 'nobody', $new_hash);
nt_test_assert($missing['ok'] === false, 'missing user fails');

$plain = nt_chgpwd_replace_user_hash($sample, 'admin', 'plaintext-not-allowed');
nt_test_assert($plain['ok'] === false, 'plaintext store rejected');

$long = <<<'PHP'
<?php
$yourls_user_passwords = array(
    "admin" => "old-hash",
);
PHP;
$long_result = nt_chgpwd_replace_user_hash($long, 'admin', $new_hash);
nt_test_assert($long_result['ok'] === true, 'long array syntax works');
nt_test_assert(str_contains($long_result['source'], nt_chgpwd_quote($new_hash)), 'long array stores hash');

if (!function_exists('yourls_phpass_hash')) {
    function yourls_phpass_hash($password) {
        return password_hash((string) $password, PASSWORD_BCRYPT);
    }
}
$stored = nt_chgpwd_hash_password('CorrectHorseBattery');
nt_test_assert(str_starts_with($stored, 'phpass:'), 'hash uses phpass prefix');
nt_test_assert(!str_contains($stored, '$'), 'stored hash uses bangs instead of dollars');
$decoded = str_replace('!', '$', substr($stored, 7));
nt_test_assert(password_verify('CorrectHorseBattery', $decoded), 'hash verifies');
nt_test_assert(!password_verify('wrong-password', $decoded), 'wrong password rejected');

echo "passed=$passed failed=$failed\n";
exit($failed === 0 ? 0 : 1);
