<?php
/**
 * Smoke test for Mailchimp tags: "tags for everyone" + "tag by answer"
 * (a dropdown/radio/checkbox whose options each map to tags), the HTTP calls
 * it makes, the admin form round trip, and the Ninja Forms importer
 * pre-filling the mapping from option values.
 *
 * Not a real WordPress bootstrap: the real alchemy-forms.php (minus update
 * checker wiring), includes/mailchimp.php, includes/import.php and
 * includes/admin-editor.php are loaded as shipped, with only the WordPress
 * helpers they call stubbed.
 *
 * Run with: php tests/test-mailchimp-tags.php
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('error_log', sys_get_temp_dir() . '/waf-mailchimp-test.log'); // keep the plugin's error_log() lines out of the output

define('ABSPATH', __DIR__ . '/');

function __($s, $d = null) { return $s; }
function esc_attr($s) { return htmlspecialchars((string) $s, ENT_QUOTES); }
function esc_html($s) { return htmlspecialchars((string) $s, ENT_QUOTES); }
function esc_attr_e($s, $d = null) { echo htmlspecialchars($s, ENT_QUOTES); }
function esc_html__($s, $d = null) { return htmlspecialchars($s, ENT_QUOTES); }
function esc_html_e($s, $d = null) { echo htmlspecialchars($s, ENT_QUOTES); }
function esc_url($s) { return $s; }
function checked($a, $b = true, $echo = true) { $r = ($a == $b) ? 'checked="checked"' : ''; if ($echo) echo $r; return $r; }
function selected($a, $b = true, $echo = true) { $r = ($a == $b) ? 'selected="selected"' : ''; if ($echo) echo $r; return $r; }
function add_action() {}
function add_filter() {}
function plugin_dir_path($f) { return '/plugin/'; }
function plugin_dir_url($f) { return '/plugin/'; }
function sanitize_text_field($s) { return trim(strip_tags((string) $s)); }
function wp_strip_all_tags($s) { return strip_tags((string) $s); }
function wp_kses_post($s) { return $s; }
function wp_json_encode($v) { return json_encode($v); }
function sanitize_email($e) { return trim((string) $e); }
function get_option($k, $d = false) { return 'admin@example.com'; }
function is_email($e) { return (bool) filter_var($e, FILTER_VALIDATE_EMAIL); }
function wp_list_pluck($list, $field) { return array_map(function ($i) use ($field) { return $i[$field]; }, $list); }
function wp_generate_uuid4() { static $n = 0; return 'uid-' . (++$n); }
function wp_create_nonce($a) { return 'nonce'; }
function number_format_i18n($n) { return (string) $n; }
function get_transient($k) { return false; }

class WP_Error {
    public $code; public $message;
    public function __construct($code = '', $message = '') { $this->code = $code; $this->message = $message; }
    public function get_error_message() { return $this->message; }
}
function is_wp_error($t) { return $t instanceof WP_Error; }

// HTTP: record every call, answer from a queue (defaults to 200 / 204).
$GLOBALS['http'] = [];
$GLOBALS['http_queue'] = [];
function http_answer($method, $url, $args) {
    $GLOBALS['http'][] = ['method' => $method, 'url' => $url, 'body' => isset($args['body']) ? json_decode($args['body'], true) : null];
    if ($GLOBALS['http_queue']) return array_shift($GLOBALS['http_queue']);
    return ['code' => $method === 'PUT' ? 200 : 204, 'body' => ''];
}
function wp_remote_request($url, $args) { return http_answer($args['method'], $url, $args); }
function wp_remote_post($url, $args) { return http_answer('POST', $url, $args); }
function wp_remote_retrieve_response_code($r) { return $r['code']; }
function wp_remote_retrieve_body($r) { return $r['body']; }

// Saved post meta for the admin round trip.
$GLOBALS['meta'] = [];
function get_post_meta($id, $key, $single = false) { return isset($GLOBALS['meta'][$id][$key]) ? $GLOBALS['meta'][$id][$key] : ''; }

// The real plugin file, minus the lines that need WordPress / the update checker.
$main = file_get_contents(__DIR__ . '/../alchemy-forms.php');
$main = preg_replace('/^require_once .*$/m', '', $main);
$main = preg_replace('/^use YahnisElsts.*$/m', '', $main);
$main = preg_replace('/\$alchemy_forms_update_checker = PucFactory::buildUpdateChecker\(.*?\);/s', '', $main);
$main = preg_replace('/\$alchemy_forms_update_checker->setBranch\(.*?\);/', '', $main);
$main = preg_replace('/^register_activation_hook.*$/m', '', $main);
eval('?>' . $main);

require __DIR__ . '/../includes/mailchimp.php';
require __DIR__ . '/../includes/import.php';
require __DIR__ . '/../includes/admin-editor.php';

$failures = 0;
function check($label, $cond) {
    global $failures;
    echo ($cond ? 'PASS' : 'FAIL') . " — $label\n";
    if (!$cond) $failures++;
}

$FOUR = 'Practice News, BeingWell, Te Rerenga, WBOPPHO Events';

// ---------------------------------------------------------------------
echo "== Tag parsing ==\n";
check('commas, spaces and newlines all separate tags', alchemy_forms_mailchimp_parse_tags("a, b\nc ,d") === ['a', 'b', 'c', 'd']);
check('blanks dropped', alchemy_forms_mailchimp_parse_tags(' , ,a,, ') === ['a']);
check('duplicates dropped, case-insensitively, first spelling kept', alchemy_forms_mailchimp_parse_tags('Beta, beta, BETA, alpha') === ['Beta', 'alpha']);
check('HTML is stripped', alchemy_forms_mailchimp_parse_tags('<b>VIP</b>') === ['VIP']);
check('each tag is capped at Mailchimp\'s 100 characters', strlen(alchemy_forms_mailchimp_parse_tags(str_repeat('x', 300))[0]) === 100);
check('an array input works too', alchemy_forms_mailchimp_parse_tags(['a', 'b']) === ['a', 'b']);
check('empty input -> no tags', alchemy_forms_mailchimp_parse_tags('') === []);

// ---------------------------------------------------------------------
echo "\n== Resolving which tags a submission gets ==\n";
$config = [
    'tags_everyone' => 'Website signup',
    'tag_field'     => 'news',
    'tag_map'       => [
        ['option' => 'All Newsletters',           'tags' => $FOUR],
        ['option' => 'Practice News (weekly)',    'tags' => 'Practice News'],
        ['option' => 'BeingWell (quarterly)',     'tags' => 'BeingWell'],
    ],
];
check('picking one option -> its tag + the everyone tag', alchemy_forms_mailchimp_resolve_tags($config, ['news' => 'BeingWell (quarterly)']) === ['Website signup', 'BeingWell']);
check('"All Newsletters" -> all four tags (+ everyone tag)', alchemy_forms_mailchimp_resolve_tags($config, ['news' => 'All Newsletters']) === array_merge(['Website signup'], array_map('trim', explode(',', $FOUR))));
check('an answer with no mapping -> only the everyone tag', alchemy_forms_mailchimp_resolve_tags($config, ['news' => 'Something else']) === ['Website signup']);
check('field not submitted (e.g. hidden by a condition) -> only the everyone tag', alchemy_forms_mailchimp_resolve_tags($config, []) === ['Website signup']);
check('checkbox answer (options joined by ", ") picks up each chosen option\'s tags',
    alchemy_forms_mailchimp_resolve_tags($config, ['news' => 'Practice News (weekly), BeingWell (quarterly)']) === ['Website signup', 'Practice News', 'BeingWell']
);
check('overlapping tags are not duplicated', alchemy_forms_mailchimp_resolve_tags($config, ['news' => 'Practice News (weekly), All Newsletters']) === ['Website signup', 'Practice News', 'BeingWell', 'Te Rerenga', 'WBOPPHO Events']);
check('no tag field configured -> nothing from the mapping', alchemy_forms_mailchimp_resolve_tags(['tags_everyone' => 'x', 'tag_map' => $config['tag_map']], ['news' => 'All Newsletters']) === ['x']);
check('nothing configured at all -> no tags', alchemy_forms_mailchimp_resolve_tags([], ['news' => 'All Newsletters']) === []);

// ---------------------------------------------------------------------
echo "\n== HTTP calls ==\n";
$base_config = ['api_key' => 'abc123-us21', 'list_id' => 'LIST1', 'email_field' => 'em', 'first_name_field' => 'fn'] + $config;
$values = ['em' => 'Jo@Example.com', 'fn' => 'Jo', 'news' => 'All Newsletters'];
$hash = md5('jo@example.com');

$GLOBALS['http'] = [];
alchemy_forms_send_to_mailchimp($base_config, $values);
check('two calls: the member upsert, then the tags', count($GLOBALS['http']) === 2 && $GLOBALS['http'][0]['method'] === 'PUT' && $GLOBALS['http'][1]['method'] === 'POST');
check('upsert goes to the lowercased-email hash on the right data center', $GLOBALS['http'][0]['url'] === "https://us21.api.mailchimp.com/3.0/lists/LIST1/members/$hash");
check('tags go to that same member\'s /tags endpoint', $GLOBALS['http'][1]['url'] === "https://us21.api.mailchimp.com/3.0/lists/LIST1/members/$hash/tags");
$sent = isset($GLOBALS['http'][1]['body']['tags']) ? $GLOBALS['http'][1]['body']['tags'] : [];
check('five tags sent, each {name, status: active}', count($sent) === 5 && $sent[0] === ['name' => 'Website signup', 'status' => 'active'] && $sent[4] === ['name' => 'WBOPPHO Events', 'status' => 'active']);
check('the member body still has no "tags" key (so existing tags are never clobbered)', !isset($GLOBALS['http'][0]['body']['tags']));

$GLOBALS['http'] = [];
alchemy_forms_send_to_mailchimp(['api_key' => 'abc123-us21', 'list_id' => 'LIST1', 'email_field' => 'em'], ['em' => 'jo@example.com']);
check('no tags configured -> only the upsert, exactly as before', count($GLOBALS['http']) === 1 && $GLOBALS['http'][0]['method'] === 'PUT');

$GLOBALS['http'] = [];
$GLOBALS['http_queue'] = [['code' => 500, 'body' => 'boom']];
alchemy_forms_send_to_mailchimp($base_config, $values);
check('if the upsert fails, no tag call is made', count($GLOBALS['http']) === 1);

$GLOBALS['http'] = [];
$GLOBALS['http_queue'] = [['code' => 200, 'body' => ''], new WP_Error('http', 'timeout')];
alchemy_forms_send_to_mailchimp($base_config, $values);
check('a failing tag call is survived quietly (the submission is unaffected)', count($GLOBALS['http']) === 2);

$GLOBALS['http'] = [];
alchemy_forms_send_to_mailchimp($base_config, ['em' => 'not-an-email', 'news' => 'All Newsletters']);
check('invalid email -> nothing sent at all', $GLOBALS['http'] === []);

// ---------------------------------------------------------------------
echo "\n== Ninja Forms importer pre-fills the mapping ==\n";
$nf = [
    'fields' => [
        ['key' => 'fn', 'type' => 'firstname', 'label' => 'First Name'],
        ['key' => 'em', 'type' => 'email', 'label' => 'Email', 'required' => 1],
        ['key' => 'news', 'type' => 'listselect', 'label' => 'Which newsletters would you like to receive?', 'options' => [
            ['label' => 'All Newsletters', 'value' => 'all'],
            ['label' => 'Practice News (weekly)', 'value' => 'Practice News'],
            ['label' => 'BeingWell (quarterly)', 'value' => 'BeingWell'],
            ['label' => 'Te Rerenga (quarterly)', 'value' => 'Te Rerenga'],
            ['label' => 'WBOPPHO Events (occasional)', 'value' => 'WBOPPHO Events'],
        ]],
    ],
    'settings' => [], 'actions' => [],
];
$parts = [['title' => '', 'formContentData' => [['cells' => [['width' => '100', 'fields' => ['fn', 'em', 'news']]]]]]];
$r  = alchemy_forms_map_nf_import($nf, $parts);
$mc = isset($r['settings']['integrations']['mailchimp']) ? $r['settings']['integrations']['mailchimp'] : [];
$news_uid = '';
foreach ($r['fields'] as $f) if ($f['label'] === 'Which newsletters would you like to receive?') $news_uid = $f['uid'];

check('the dropdown\'s uid is the tag field', $news_uid !== '' && ($mc['tag_field'] ?? '') === $news_uid);
check('"All Newsletters" gets all four tags', ($mc['tag_map'][0] ?? null) === ['option' => 'All Newsletters', 'tags' => $FOUR]);
check('"Practice News (weekly)" -> Practice News (label differs from the tag)', ($mc['tag_map'][1] ?? null) === ['option' => 'Practice News (weekly)', 'tags' => 'Practice News']);
check('all five options mapped', count($mc['tag_map'] ?? []) === 5);
check('Mailchimp is left switched OFF (no key/audience in the export)', ($mc['enabled'] ?? 1) === 0 && ($mc['api_key'] ?? 'x') === '' && ($mc['list_id'] ?? 'x') === '');
$note = implode(' ', array_filter($r['summary'], function ($s) { return strpos($s, 'Mailchimp') !== false; }));
check('the import summary tells you what happened, with an example', strpos($note, '"Practice News (weekly)" → Practice News') !== false);
check('...and flags the "all" handling for review', strpos($note, 'value "all"') !== false);

$nf2 = $nf; $nf2['fields'][2]['options'] = [['label' => 'Yes', 'value' => 'yes'], ['label' => 'No', 'value' => 'no']];
check('values that are just the label in another case -> not treated as tags', !isset(alchemy_forms_map_nf_import($nf2, $parts)['settings']['integrations']));
$nf3 = $nf; $nf3['fields'][2]['options'] = [['label' => 'Under 18', 'value' => '1'], ['label' => '18+', 'value' => '2']];
check('purely numeric values (quiz scores) -> not treated as tags', !isset(alchemy_forms_map_nf_import($nf3, $parts)['settings']['integrations']));
$nf4 = $nf; $nf4['fields'][2]['options'] = [['label' => 'A', 'value' => ''], ['label' => 'B', 'value' => '']];
check('options with no stored values -> nothing pre-filled', !isset(alchemy_forms_map_nf_import($nf4, $parts)['settings']['integrations']));
$nf5 = $nf;
$nf5['fields'][] = ['key' => 'other', 'type' => 'listradio', 'label' => 'Second picker', 'options' => [['label' => 'One (1st)', 'value' => 'Uno']]];
$parts5 = [['title' => '', 'formContentData' => [['cells' => [['width' => '100', 'fields' => ['fn', 'em', 'news', 'other']]]]]]];
$r5   = alchemy_forms_map_nf_import($nf5, $parts5);
$mc5  = $r5["settings"]["integrations"]["mailchimp"];
$uids5 = [];
foreach ($r5["fields"] as $f5) $uids5[$f5["label"]] = $f5["uid"];
check("with two qualifying fields only the FIRST is pre-filled", $mc5["tag_field"] === $uids5["Which newsletters would you like to receive?"] && $mc5["tag_field"] !== $uids5["Second picker"]);

// ---------------------------------------------------------------------
echo "\n== Admin form round trip (render the tab, post it back, save) ==\n";
$GLOBALS['meta'][55] = ['_wa_form_fields' => $r['fields'], '_wa_form_settings' => $r['settings']];
$post = (object) ['ID' => 55];
ob_start();
alchemy_forms_mailchimp_tab($post, alchemy_forms_field_picker(55));
$html = ob_get_clean();

$dom = new DOMDocument();
@$dom->loadHTML('<?xml encoding="utf-8"?><div>' . $html . '</div>');
$pairs = [];
foreach ($dom->getElementsByTagName('input') as $in) {
    $type = $in->getAttribute('type');
    if ($type === 'checkbox' || $type === 'radio') { if (!$in->hasAttribute('checked')) continue; }
    if ($in->getAttribute('name') !== '') $pairs[] = rawurlencode($in->getAttribute('name')) . '=' . rawurlencode($in->getAttribute('value'));
}
foreach ($dom->getElementsByTagName('select') as $sel) {
    foreach ($sel->getElementsByTagName('option') as $opt) {
        if ($opt->hasAttribute('selected')) $pairs[] = rawurlencode($sel->getAttribute('name')) . '=' . rawurlencode($opt->getAttribute('value'));
    }
}
parse_str(implode('&', $pairs), $posted);
$posted_cfg = isset($posted['wa_settings']['integrations']['mailchimp']) ? $posted['wa_settings']['integrations']['mailchimp'] : [];
$saved = alchemy_forms_sanitize_mailchimp_config($posted_cfg);

check('the rendered tab pre-selects the tag field', ($posted_cfg['tag_field'] ?? '') === $news_uid);
check('all five option rows are rendered with their saved tags', count($posted_cfg['tag_map'][$news_uid] ?? []) === 5 && ($posted_cfg['tag_map'][$news_uid][0]['tags'] ?? '') === $FOUR);
check('posting it straight back saves the identical tag map', $saved['tag_map'] === $mc['tag_map'] && $saved['tag_field'] === $news_uid);
check('the visible block is the selected field\'s (others would be display:none)', preg_match('/data-field="' . preg_quote($news_uid, '/') . '"\s*>/', $html) === 1);

// What an admin editing the form would post.
$edit = $posted_cfg;
$edit['tags_everyone'] = ' Website signup , website signup, <b>Newsletter</b> ';
$edit['tag_map'][$news_uid][2]['tags'] = '';            // clear BeingWell's tag
$edit['tag_map']['some-other-field'] = [['option' => 'X', 'tags' => 'ignored']];
$saved2 = alchemy_forms_sanitize_mailchimp_config($edit);
check('tags for everyone are cleaned and de-duplicated', $saved2['tags_everyone'] === 'Website signup, Newsletter');
check('an option left with no tags is dropped from the map', count($saved2['tag_map']) === 4 && !in_array('BeingWell (quarterly)', array_column($saved2['tag_map'], 'option'), true));
check('rows posted for a field that is not the chosen one are ignored', !in_array('X', array_column($saved2['tag_map'], 'option'), true));
$edit3 = $posted_cfg; $edit3['tag_field'] = '';
check('choosing "— None —" clears the mapping', alchemy_forms_sanitize_mailchimp_config($edit3)['tag_map'] === []);
$edit4 = $posted_cfg; foreach ($edit4['tag_map'][$news_uid] as &$row) $row['tags'] = ''; unset($row);
$s4 = alchemy_forms_sanitize_mailchimp_config($edit4);
check('a chosen field with no tags at all stores no field choice either', $s4['tag_field'] === '' && $s4['tag_map'] === []);
check('the pre-existing settings (key, audience, field mapping) still save as before',
    ($c = alchemy_forms_sanitize_mailchimp_config(['enabled' => '1', 'api_key' => ' k-us1 ', 'list_id' => 'L', 'email_field' => 'e'])) && $c['enabled'] === 1 && $c['api_key'] === 'k-us1' && $c['list_id'] === 'L' && $c['email_field'] === 'e'
);

echo "\n" . ($failures === 0 ? "ALL CHECKS PASSED" : "$failures CHECK(S) FAILED") . "\n";
exit($failures === 0 ? 0 : 1);
