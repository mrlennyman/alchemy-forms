<?php
/**
 * Smoke test for: multiple-file upload fields, the button margin / radius
 * settings, the file-upload box background/padding settings, and the
 * entry-view URL helper.
 *
 * Not a real WordPress bootstrap. The real functions under test are loaded
 * as shipped — alchemy-forms.php (minus its plugin-update-checker wiring),
 * includes/render.php and includes/entries.php — with only the WordPress
 * helpers they call stubbed.
 *
 * Run with: php tests/test-uploads-and-button-style.php
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

// ---------------------------------------------------------------------
// Stubs
// ---------------------------------------------------------------------
$fake_abspath = sys_get_temp_dir() . '/waf-test-' . getmypid() . '/';
@mkdir($fake_abspath . 'wp-admin/includes', 0777, true);
foreach (['file', 'image', 'media'] as $f) file_put_contents($fake_abspath . "wp-admin/includes/$f.php", "<?php\n");
register_shutdown_function(function () use ($fake_abspath) {
    foreach (['file', 'image', 'media'] as $f) @unlink($fake_abspath . "wp-admin/includes/$f.php");
    @rmdir($fake_abspath . 'wp-admin/includes'); @rmdir($fake_abspath . 'wp-admin'); @rmdir($fake_abspath);
});
define('ABSPATH', $fake_abspath);

function __($s, $d = null) { return $s; }
function esc_attr($s) { return htmlspecialchars((string) $s, ENT_QUOTES); }
function esc_html($s) { return htmlspecialchars((string) $s, ENT_QUOTES); }
function esc_textarea($s) { return htmlspecialchars((string) $s, ENT_QUOTES); }
function esc_html__($s, $d = null) { return htmlspecialchars($s, ENT_QUOTES); }
function esc_html_e($s, $d = null) { echo htmlspecialchars($s, ENT_QUOTES); }
function wp_kses_post($s) { return $s; }
function checked($a, $b = true, $echo = true) { $r = ($a == $b) ? 'checked="checked"' : ''; if ($echo) echo $r; return $r; }
function selected($a, $b = true, $echo = true) { $r = ($a == $b) ? 'selected="selected"' : ''; if ($echo) echo $r; return $r; }
function add_shortcode() {}
function add_action() {}
function plugin_dir_path($f) { return '/plugin/'; }
function plugin_dir_url($f) { return 'https://x.test/plugin/'; }
function sanitize_hex_color($c) { return preg_match('/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/', (string) $c) ? $c : null; }
function sanitize_file_name($s) { return preg_replace('/[^A-Za-z0-9._-]/', '-', $s); }

class WP_Error {
    public $code; public $message;
    public function __construct($code = '', $message = '') { $this->code = $code; $this->message = $message; }
    public function get_error_message() { return $this->message; }
}
function is_wp_error($t) { return $t instanceof WP_Error; }

$GLOBALS['stored'] = [];
function wp_check_filetype_and_ext($tmp, $name) {
    $map = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    return ['type' => isset($map[$ext]) ? $map[$ext] : false];
}
function wp_handle_upload($file, $o) {
    $GLOBALS['stored'][] = $file['name'];
    return ['file' => '/up/' . $file['name'], 'url' => 'https://x.test/up/' . $file['name'], 'type' => 'x'];
}
function wp_insert_attachment() { static $id = 100; return ++$id; }
function wp_update_attachment_metadata() {}
function wp_generate_attachment_metadata() { return []; }
function wp_get_attachment_url($id) { return 'https://x.test/media/' . $id; }

// The real plugin file, minus the lines that need WordPress / the update checker.
$main = file_get_contents(__DIR__ . '/../alchemy-forms.php');
$main = preg_replace('/^require_once .*$/m', '', $main);
$main = preg_replace('/^use YahnisElsts.*$/m', '', $main);
$main = preg_replace('/\$alchemy_forms_update_checker = PucFactory::buildUpdateChecker\(.*?\);/s', '', $main);
$main = preg_replace('/\$alchemy_forms_update_checker->setBranch\(.*?\);/', '', $main);
$main = preg_replace('/^register_activation_hook.*$/m', '', $main);
eval('?>' . $main);

require __DIR__ . '/../includes/render.php';
require __DIR__ . '/../includes/entries.php';

$failures = 0;
function check($label, $cond) {
    global $failures;
    echo ($cond ? 'PASS' : 'FAIL') . " — $label\n";
    if (!$cond) $failures++;
}

/** Builds the parallel-array $_FILES entry PHP creates for an <input name="x[]" multiple>. */
function set_files($key, array $names, array $overrides = []) {
    $f = ['name' => [], 'type' => [], 'tmp_name' => [], 'error' => [], 'size' => []];
    foreach ($names as $i => $n) {
        $f['name'][]     = $n;
        $f['type'][]     = '';
        $f['tmp_name'][] = $n === '' ? '' : '/tmp/php' . $i;
        $f['error'][]    = $n === '' ? UPLOAD_ERR_NO_FILE : UPLOAD_ERR_OK;
        $f['size'][]     = $n === '' ? 0 : 1000;
    }
    foreach ($overrides as $prop => $byIndex) foreach ($byIndex as $i => $v) $f[$prop][$i] = $v;
    $_FILES = [$key => $f];
    $GLOBALS['stored'] = [];
}

// ---------------------------------------------------------------------
echo "== Multiple uploads: alchemy_forms_handle_uploads() ==\n";
$errors = [];
set_files('waf_1_certs', ['a.pdf', 'b.png', 'c.jpg']);
$r = alchemy_forms_handle_uploads('waf_1_certs', true, 'Certificates', $errors);
check('three valid files -> three results, no errors', count($r) === 3 && !$errors);
check('every file was stored', $GLOBALS['stored'] === ['a.pdf', 'b.png', 'c.jpg']);
check('results are url/path/id in order', $r[0]['path'] === '/up/a.pdf' && $r[2]['path'] === '/up/c.jpg' && $r[1]['id'] === 102);

$errors = [];
set_files('waf_1_certs', ['']);
$r = alchemy_forms_handle_uploads('waf_1_certs', true, 'Certificates', $errors);
check('nothing chosen on a required field -> "is required" error', $r === [] && $errors === ['Certificates is required.']);

$errors = [];
$r = alchemy_forms_handle_uploads('waf_1_certs', false, 'Certificates', $errors);
check('nothing chosen on an optional field -> no error', $r === [] && !$errors);

$errors = [];
set_files('waf_1_certs', ['a.pdf', '', 'b.png']);
$r = alchemy_forms_handle_uploads('waf_1_certs', false, 'Certificates', $errors);
check('an empty slot between real files is skipped', count($r) === 2 && !$errors);

$errors = [];
set_files('waf_1_certs', ['a.pdf', 'evil.exe', 'c.jpg']);
$r = alchemy_forms_handle_uploads('waf_1_certs', false, 'Certificates', $errors);
check('one bad file type -> error naming that file', count($errors) === 1 && strpos($errors[0], 'evil.exe') !== false && strpos($errors[0], 'PDF, JPG or PNG') !== false);
check('...and NOTHING was stored (all validated before any is moved)', $r === [] && $GLOBALS['stored'] === []);

$errors = [];
set_files('waf_1_certs', ['a.pdf', 'big.png'], ['size' => [1 => 6 * 1024 * 1024]]);
$r = alchemy_forms_handle_uploads('waf_1_certs', false, 'Certificates', $errors);
check('a file over 5MB -> error naming it, nothing stored', count($errors) === 1 && strpos($errors[0], 'big.png') !== false && strpos($errors[0], '5MB') !== false && $GLOBALS['stored'] === []);

$errors = [];
set_files('waf_1_certs', ['a.pdf', 'b.png'], ['error' => [0 => UPLOAD_ERR_PARTIAL]]);
$r = alchemy_forms_handle_uploads('waf_1_certs', false, 'Certificates', $errors);
check('a PHP-level upload error on one file -> error, nothing stored', count($errors) === 1 && strpos($errors[0], 'a.pdf') !== false && $GLOBALS['stored'] === []);

$errors = [];
set_files('waf_1_certs', array_map(function ($i) { return "f$i.pdf"; }, range(1, ALCHEMY_FORMS_MAX_FILES_PER_FIELD + 1)));
$r = alchemy_forms_handle_uploads('waf_1_certs', false, 'Certificates', $errors);
check('more than the maximum -> one clear error, nothing stored', $r === [] && count($errors) === 1 && $GLOBALS['stored'] === [] && strpos($errors[0], (string) ALCHEMY_FORMS_MAX_FILES_PER_FIELD) !== false);

$errors = [];
$_FILES = ['waf_1_certs' => ['name' => 'solo.pdf', 'type' => '', 'tmp_name' => '/tmp/x', 'error' => 0, 'size' => 10]];
$r = alchemy_forms_handle_uploads('waf_1_certs', false, 'Certificates', $errors);
check('a browser that sent one plain (non-array) file still works', count($r) === 1 && !$errors);

echo "\n== Single upload: alchemy_forms_handle_upload() behaves as before ==\n";
$errors = [];
$_FILES = ['waf_2_photo' => ['name' => 'me.png', 'type' => '', 'tmp_name' => '/tmp/x', 'error' => 0, 'size' => 10]];
$r = alchemy_forms_handle_upload('waf_2_photo', false, 'Photo', $errors);
check('valid single file -> result', $r && $r['path'] === '/up/me.png' && !$errors);

$errors = [];
$_FILES = ['waf_2_photo' => ['name' => 'me.gif', 'type' => '', 'tmp_name' => '/tmp/x', 'error' => 0, 'size' => 10]];
$r = alchemy_forms_handle_upload('waf_2_photo', false, 'Photo', $errors);
check('bad type -> the original error message, unchanged', $r === null && $errors === ['Please upload a PDF, JPG or PNG file.']);

$errors = [];
$_FILES = [];
$r = alchemy_forms_handle_upload('waf_2_photo', true, 'Photo', $errors);
check('required + empty -> "is required"', $r === null && $errors === ['Photo is required.']);

// ---------------------------------------------------------------------
echo "\n== File field markup ==\n";
function render_field($field) {
    $field += ['name' => 'waf_1_certs', 'width' => 'full', 'label' => 'Certificates'];
    ob_start();
    alchemy_forms_render_field_markup($field, 7, [], []);
    return ob_get_clean();
}
$html = render_field(['type' => 'file', 'multiple' => 1]);
check('multiple: input is named with [] so PHP collects every file', strpos($html, 'name="waf_1_certs[]"') !== false);
check('multiple: has the multiple attribute', preg_match('/<input type="file"[^>]*\smultiple[\s>]/', $html) === 1);
check('multiple: hint mentions "each" and the max', strpos($html, 'up to 5MB each') !== false && strpos($html, (string) ALCHEMY_FORMS_MAX_FILES_PER_FIELD) !== false);
$html = render_field(['type' => 'file']);
check('single (default): plain name, no multiple attribute', strpos($html, 'name="waf_1_certs"') !== false && strpos($html, 'multiple') === false);
check('single: original hint text', strpos($html, 'PDF, JPG or PNG, up to 5MB<') !== false);

// ---------------------------------------------------------------------
echo "\n== Entry view URL helper ==\n";
check('several URLs, one per line, are all returned', alchemy_forms_entry_value_urls("https://x.test/a.pdf\nhttps://x.test/b.png") === ['https://x.test/a.pdf', 'https://x.test/b.png']);
check('a single URL (existing single-file entries) still works', alchemy_forms_entry_value_urls('https://x.test/a.pdf') === ['https://x.test/a.pdf']);
check('CRLF line endings are fine', count(alchemy_forms_entry_value_urls("https://x.test/a.pdf\r\nhttps://x.test/b.png\r\n")) === 2);
check('ordinary text is not treated as URLs', alchemy_forms_entry_value_urls('Hello there') === []);
check('text mixed with a URL line is NOT linked as a URL list', alchemy_forms_entry_value_urls("see:\nhttps://x.test/a.pdf") === []);
check('an empty value is not a URL list', alchemy_forms_entry_value_urls('') === []);
check('a non-string value is not a URL list', alchemy_forms_entry_value_urls(['x']) === []);

// ---------------------------------------------------------------------
echo "\n== Style resolution: button radius/margin, upload box ==\n";
function vars_of($style) {
    $r = alchemy_forms_resolve_style($style);
    preg_match_all('/(--[a-z0-9-]+):\s*([^;]+);/', $r['inline'], $m, PREG_SET_ORDER);
    $out = [];
    foreach ($m as $pair) $out[$pair[1]] = trim($pair[2]);
    return [$out, $r];
}

[$v, $r] = vars_of([]);
check('defaults: button radius follows the corner radius', $v['--wa-button-radius'] === 'var(--wa-radius)');
check('defaults: no button margin class (theme margins untouched)', $r['button_margin_active'] === false);
check('defaults: upload box padding is the old 1rem (16px)', $v['--wa-upload-padding'] === '16px');
check('defaults: upload box background follows the Inputs background', $v['--wa-upload-bg'] === 'var(--wa-input-bg)');

[$v] = vars_of(['button_radius' => 999]);
check('button radius 999 -> 999px', $v['--wa-button-radius'] === '999px');
[$v] = vars_of(['button_radius' => 0]);
check('button radius 0 is respected (square), not treated as "empty"', $v['--wa-button-radius'] === '0px');
[$v] = vars_of(['button_radius' => '']);
check('blank button radius -> follows corner radius', $v['--wa-button-radius'] === 'var(--wa-radius)');
[$v] = vars_of(['button_radius' => 'abc']);
check('junk button radius -> follows corner radius', $v['--wa-button-radius'] === 'var(--wa-radius)');
[$v] = vars_of(['button_radius' => 99999]);
check('huge button radius is clamped to 999px', $v['--wa-button-radius'] === '999px');

[$v, $r] = vars_of(['button_margin_top' => -12, 'button_margin_left' => 8]);
check('negative margin comes through', $v['--wa-button-margin-top'] === '-12px');
check('positive margin comes through, other sides stay 0', $v['--wa-button-margin-left'] === '8px' && $v['--wa-button-margin-right'] === '0px' && $v['--wa-button-margin-bottom'] === '0px');
check('any non-zero side turns the margin class on', $r['button_margin_active'] === true);
[$v] = vars_of(['button_margin_top' => 5000, 'button_margin_bottom' => -5000]);
check('margins are clamped to +/-200px', $v['--wa-button-margin-top'] === '200px' && $v['--wa-button-margin-bottom'] === '-200px');
[$v] = vars_of(['button_margin_top' => 'abc']);
check('junk margin -> 0', $v['--wa-button-margin-top'] === '0px');

[$v] = vars_of(['upload_bg_color' => '#112233']);
check('upload background color is used', $v['--wa-upload-bg'] === '#112233');
[$v] = vars_of(['upload_bg_color' => '#112233', 'upload_bg_transparent' => 1]);
check('transparent beats a chosen color', $v['--wa-upload-bg'] === 'transparent');
[$v] = vars_of(['upload_bg_transparent' => 1]);
check('transparent alone works', $v['--wa-upload-bg'] === 'transparent');
[$v] = vars_of(['upload_bg_color' => 'red;}body{display:none']);
check('a malicious/invalid color is rejected and falls back (no CSS injection)', $v['--wa-upload-bg'] === 'var(--wa-input-bg)');
[$v] = vars_of(['upload_padding' => 0]);
check('upload padding 0 is respected', $v['--wa-upload-padding'] === '0px');
[$v] = vars_of(['upload_padding' => 500]);
check('upload padding is clamped to 100px', $v['--wa-upload-padding'] === '100px');
[$v] = vars_of(['upload_padding' => -5]);
check('negative upload padding is clamped to 0', $v['--wa-upload-padding'] === '0px');

echo "\n== Stylesheet wiring ==\n";
$css = alchemy_forms_frontend_css();
check('submit + nav buttons use the button radius var (not the corner radius)', substr_count($css, 'border-radius: var(--wa-button-radius)') === 2);
check('upload box uses the padding + background vars', strpos($css, 'padding: var(--wa-upload-padding); background: var(--wa-upload-bg)') !== false);
check('margin rule is scoped behind the .wa-button-margin wrapper class', strpos($css, '.wa-button-margin .wa-form-submit') !== false);
check('Back button keeps its auto right margin (margin rule doesn\'t set margin-right on it)',
    strpos($css, '.wa-form-step-nav .wa-form-prev { margin-right: auto; }') !== false
    && preg_match('/\.wa-button-margin \.wa-form-step-nav \.wa-form-prev \{[^}]*margin-right/', $css) === 0
);

echo "\n" . ($failures === 0 ? "ALL CHECKS PASSED" : "$failures CHECK(S) FAILED") . "\n";
exit($failures === 0 ? 0 : 1);
