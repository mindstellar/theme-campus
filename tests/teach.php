<?php
/*
 * This file is part of Campus, a Shopclass (Mindstellar) theme.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 *
 * Distributed under the GNU General Public License v3.0 or later. See LICENSE.
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

/**
 * The LMS teacher pages: user-custom.php gives the teach routes the account layout, the teach sheet loads on
 * those routes only, and an order's page lights core's Your orders entry.
 * Usage:  php tests/teach.php
 */

define('CAMPUS_DIR', dirname(__DIR__));
define('ABS_PATH', __DIR__);
$GLOBALS['route']  = '';
$GLOBALS['is_teacher'] = false;
$GLOBALS['paths']  = [];
$GLOBALS['styles'] = [];
require_once CAMPUS_DIR . '/inc/account.php';

function osc_esc_html($text = ''): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8', false);
}
function __(string $text, string $domain = ''): string
{
    return $text;
}
function campus_route_is(string $id): bool
{
    return $GLOBALS['route'] === $id;
}
function campus_asset(string $file): string
{
    return '/' . $file;
}
function osc_enqueue_style(string $handle, string $url = ''): void
{
    $GLOBALS['styles'][] = $handle;
}
function campus_icon(string $name, bool $small = false): string
{
    return '[ico:' . $name . ']';
}
function osc_current_web_theme_path(string $f): void
{
    $GLOBALS['paths'][] = $f;
}
function osc_render_file(): void
{
    echo '<div class="lms-t">PAGE</div>';
}
function osc_gui_custom_heading(): string
{
    return 'Core';
}
function osc_page_title(): string
{
    return 'T';
}
function osc_gui_view(string $a, string $b, array $c = []): void
{
    echo '[core-fallback]';
}
function osc_account_nav(): string
{
    return '[nav]';
}

function page(string $route): string
{
    $GLOBALS['route'] = $route;
    $GLOBALS['paths'] = [];
    ob_start();
    (static function (): void {
        require CAMPUS_DIR . '/user-custom.php';
    })();

    return (string) ob_get_clean();
}
function publicPage(string $route): string
{
    $GLOBALS['route'] = $route;
    $GLOBALS['paths'] = [];
    ob_start();
    (static function (): void {
        require CAMPUS_DIR . '/custom.php';
    })();

    return (string) ob_get_clean();
}
function __get(string $key): string
{
    return '';
}
function teacherSheet(string $route): bool
{
    $GLOBALS['route']  = $route;
    $GLOBALS['styles'] = [];
    campus_enqueue_teach_styles();

    return in_array('campus-teacher', $GLOBALS['styles'], true);
}
function sheet(string $route): bool
{
    $GLOBALS['route']  = $route;
    $GLOBALS['styles'] = [];
    campus_enqueue_teach_styles();

    return in_array('campus-teach', $GLOBALS['styles'], true) && in_array('campus-account', $GLOBALS['styles'], true);
}

$checks = [
    'the theme adds no match to core\'s Your orders entry' => !function_exists('campus_orders_entry'),
    'no teach sheet on the home page'      => !sheet('') && $GLOBALS['styles'] === [],
    'no teach sheet on My courses'         => !sheet('lms-learn'),
];

$GLOBALS['is_teacher'] = true;
foreach (['lms-teach', 'lms-teach-courses', 'lms-teach-course', 'lms-teach-outline', 'lms-teach-lesson', 'lms-teach-quiz', 'lms-teach-students', 'lms-teach-earnings'] as $route) {
    $checks["$route: account and teacher styles"] = sheet($route);
    $out = page($route);
    $checks["$route: account layout"] = str_contains($out, 'class="acct"') && str_contains($out, 'class="acct-main"') && str_contains($out, '<div class="lms-t">PAGE</div>')
        && in_array('common/header.php', $GLOBALS['paths'], true) && in_array('common/footer.php', $GLOBALS['paths'], true);
}
$checks['the teacher page sheet loads on that page only'] = teacherSheet('lms-teacher-page') && !teacherSheet('lms-teach') && !teacherSheet('') && !teacherSheet('lms-learn');
$checks['the teacher page has no account sheet'] = !sheet('lms-teacher-page');
$open = publicPage('lms-teacher-page');
$checks['the teacher page sits in the wrap between header and footer'] = str_contains($open, '<div class="wrap"><div class="lms-t">PAGE</div></div>') && $GLOBALS['paths'] === ['common/header.php', 'common/footer.php'] && !str_contains($open, 'class="acct"');
$menu = campus_teach_menu_icons([
    ['name' => 'Teaching', 'class' => 'opt_lms_teach', 'icon' => 'graduation'],
    ['name' => 'Students', 'class' => 'opt_lms_teach_students', 'icon' => 'graduation', 'url' => '/s'],
]);
$checks['the Students entry gets its own icon, the others keep theirs'] = $menu[1]['icon'] === 'user' && $menu[1]['url'] === '/s' && $menu[0]['icon'] === 'graduation';
$menu = campus_teach_menu_icons([['name' => 'Earnings', 'class' => 'opt_lms_teach_earnings', 'icon' => 'graduation', 'url' => '/e']]);
$checks['the Earnings entry gets the receipt icon'] = $menu[0]['icon'] === 'receipt' && $menu[0]['url'] === '/e';
$checks['a menu that is not a list passes through'] = campus_teach_menu_icons('x') === 'x';
$checks['other route keeps core layout'] = str_contains(page('campus-order'), '[core-fallback]');

$failed = 0;
foreach ($checks as $what => $ok) {
    if (!$ok) {
        $failed++;
        echo 'FAIL  ' . $what . "\n";
    }
}
echo $failed === 0 ? 'PASS  ' . count($checks) . " cases\n" : "$failed failed\n";
exit($failed === 0 ? 0 : 1);
