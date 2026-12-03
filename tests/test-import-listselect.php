<?php
/**
 * Smoke test for the Ninja Forms importer's handling of dropdown
 * ("listselect") fields — previously skipped with "listselect fields aren't
 * supported" even though the import page lists dropdowns as carried over.
 *
 * Runs the real alchemy_forms_map_nf_import() against a small export shaped
 * like a real .nff (fields + parts/rows/cells layout), with the handful of
 * WordPress helpers it calls stubbed.
 *
 * Run with: php tests/test-import-listselect.php
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

define('ABSPATH', __DIR__ . '/');

function __($s, $d = null) { return $s; }
function add_action() {}
function sanitize_text_field($s) { return trim(strip_tags((string) $s)); }
function wp_strip_all_tags($s) { return strip_tags((string) $s); }
function wp_kses_post($s) { return $s; }
function wp_list_pluck($list, $field) { return array_map(function ($i) use ($field) { return $i[$field]; }, $list); }
function wp_generate_uuid4() { static $n = 0; return 'uid-' . (++$n); }
function alchemy_forms_parse_recipients($v) { return array_filter(array_map('trim', explode(',', (string) $v))); }
function alchemy_forms_condition_ineligible_types() { return ['checkbox', 'file']; }

// Real helpers, lifted from alchemy-forms.php so the test can't drift from them.
$main = file_get_contents(__DIR__ . '/../alchemy-forms.php');
foreach (['alchemy_forms_option_field_types'] as $fn) {
    if (!preg_match('/function ' . $fn . '\(\)\s*\{.*?\n\}/s', $main, $m)) {
        fwrite(STDERR, "FAIL: could not find $fn() in alchemy-forms.php\n");
        exit(1);
    }
    eval($m[0]);
}

require __DIR__ . '/../includes/mailchimp.php';
require __DIR__ . '/../includes/import.php';

$failures = 0;
function check($label, $cond) {
    global $failures;
    echo ($cond ? 'PASS' : 'FAIL') . " — $label\n";
    if (!$cond) $failures++;
}

$data = [
    'fields' => [
        ['key' => 'name', 'type' => 'textbox', 'label' => 'Name', 'required' => 1],
        ['key' => 'news', 'type' => 'listselect', 'label' => 'Which newsletters would you like to receive?', 'required' => 1, 'options' => [
            ['label' => 'Weekly digest', 'value' => 'weekly'],
            ['label' => '', 'value' => ''],
            ['label' => 'Monthly roundup', 'value' => 'monthly'],
        ]],
        ['key' => 'when', 'type' => 'listmultiselect', 'label' => 'Days', 'options' => [['label' => 'Mon', 'value' => 'mon']]],
        ['key' => 'extra', 'type' => 'textbox', 'label' => 'Anything else?'],
    ],
    'settings' => ['conditions' => [
        // Show "Anything else?" only when the dropdown equals "Monthly roundup".
        ['when' => [['key' => 'news', 'comparator' => 'equal', 'value' => 'Monthly roundup']], 'then' => [['trigger' => 'show_field', 'key' => 'extra']]],
    ]],
    'actions' => [],
];
$parts = [[
    'title' => '',
    'formContentData' => [
        ['cells' => [['width' => '100', 'fields' => ['name']]]],
        ['cells' => [['width' => '100', 'fields' => ['news']]]],
        ['cells' => [['width' => '100', 'fields' => ['when']]]],
        ['cells' => [['width' => '100', 'fields' => ['extra']]]],
    ],
]];

$r = alchemy_forms_map_nf_import($data, $parts);
$by_label = [];
foreach ($r['fields'] as $f) $by_label[$f['label']] = $f;

echo "== listselect (dropdown) ==\n";
check('type map knows listselect', alchemy_forms_nf_type_map()['listselect'] === 'select');
check('the dropdown is imported, not skipped', isset($by_label['Which newsletters would you like to receive?']));
$dd = $by_label['Which newsletters would you like to receive?'] ?? [];
check('imported as a select field', ($dd['type'] ?? '') === 'select');
check('required flag carried over', ($dd['required'] ?? 0) === 1);
check('options carried over, blank option dropped', ($dd['options'] ?? []) === ['Weekly digest', 'Monthly roundup']);
check('no "Skipped ... listselect" warning in the summary', count(array_filter($r['summary'], function ($s) { return strpos($s, 'listselect') !== false; })) === 0);

echo "\n== A condition triggered by the dropdown works ==\n";
check('"Anything else?" shows only when the dropdown equals Monthly roundup',
    ($by_label['Anything else?']['condition'] ?? null) === ['field' => $dd['uid'] ?? '', 'comparator' => 'equals', 'value' => 'Monthly roundup']
);

echo "\n== Unrelated unsupported types still skipped with a warning ==\n";
check('listmultiselect is still skipped', !isset($by_label['Days']));
check('and says so in the summary', count(array_filter($r['summary'], function ($s) { return strpos($s, 'listmultiselect') !== false; })) === 1);

echo "\n" . ($failures === 0 ? "ALL CHECKS PASSED" : "$failures CHECK(S) FAILED") . "\n";
exit($failures === 0 ? 0 : 1);
