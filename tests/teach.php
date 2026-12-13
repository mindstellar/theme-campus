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
 * The LMS teacher pages: the account nav is core's, with a Teaching group for a teacher and none for a member, the
 * current teach page lit, user-custom.php gives the four teach routes the account layout, and the teach sheet
 * loads on those routes only.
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
require_once __DIR__ . '/lib/account-nav.php';

function osc_billing_enabled(): bool
{
    return true;
}
function osc_billing_orders_url(): string
{
    return '/orders';
}

function nav(string $route, bool $teacher): string
{
    $GLOBALS['route']      = $route;
    $GLOBALS['is_teacher'] = $teacher;
    $GLOBALS['nav_items']  = [
        ['name' => 'Dashboard', 'url' => '/d', 'class' => 'opt_dashboard'],
        ['name' => 'Log out', 'url' => '/out', 'class' => 'opt_logout'],
    ];
    if ($teacher) {
        $GLOBALS['nav_items'][] = ['name' => 'Teaching', 'url' => '/teach', 'class' => 'opt_lms_teach', 'group' => 'teaching', 'match' => ['route:lms-teach']];
        $GLOBALS['nav_items'][] = ['name' => 'Courses I teach', 'url' => '/teach/courses', 'class' => 'opt_lms_teach_courses', 'group' => 'teaching', 'match' => ['route:lms-teach-courses']];
    }

    return campus_account_nav('');
}
function dom(string $html): DOMXPath
{
    $doc = new DOMDocument();
    @$doc->loadHTML('<?xml encoding="utf-8"?>' . $html);

    return new DOMXPath($doc);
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
function sheet(string $route): bool
{
    $GLOBALS['route']  = $route;
    $GLOBALS['styles'] = [];
    campus_enqueue_teach_styles();

    return in_array('campus-teach', $GLOBALS['styles'], true) && in_array('campus-account', $GLOBALS['styles'], true);
}

$teacher = nav('lms-teach', true);
$member  = nav('lms-teach', false);
$courses = nav('lms-teach-courses', true);
$outline = nav('lms-teach-outline', true);
$home    = nav('', true);

$t  = dom($teacher);
$c  = dom($courses);
$m  = dom($member);
$checks = [
    'nav is core\'s, not a theme list'     => $t->query('//nav[@class="oe-account-nav"]')->length === 1 && !str_contains($teacher, 'acct-nav'),
    'teacher: both links in the teaching list' => $t->query('//ul[@data-group="teaching"]//a[@href="/teach"]')->length === 1 && $t->query('//ul[@data-group="teaching"]//a[@href="/teach/courses"]')->length === 1,
    'member: no teaching list'             => $m->query('//ul[@data-group="teaching"]')->length === 0 && !str_contains($member, '/teach'),
    'teaching home is marked'              => $t->query('//a[@aria-current="page"]')->length === 1 && $t->query('//a[@aria-current="page"]/@href')->item(0)->nodeValue === '/teach',
    'courses page is marked'               => $c->query('//a[@aria-current="page"]')->length === 1 && $c->query('//a[@aria-current="page"]/@href')->item(0)->nodeValue === '/teach/courses',
    'another page marks no teach link'     => dom($home)->query('//a[@aria-current="page"]')->length === 0,
    'the order entry is lit on an order page' => (function (): bool {
        $GLOBALS['route'] = 'campus-order';
        $items = campus_orders_entry([['name' => 'Your orders', 'url' => '/o', 'class' => 'opt_billing_orders', 'order' => 30]]);

        return count($items) === 1 && in_array('route:campus-order', $items[0]['match'], true) && $items[0]['order'] === 30;
    })(),
    'campus adds its own order entry with keys' => (function (): bool {
        $items = campus_orders_entry([]);

        return count($items) === 1 && $items[0]['icon'] === 'receipt' && $items[0]['match'] === ['route:campus-order'];
    })(),
    'teach sheet on all four routes'       => sheet('lms-teach') && sheet('lms-teach-courses') && sheet('lms-teach-course') && sheet('lms-teach-outline'),
    'no teach sheet on the home page'      => !sheet('') && $GLOBALS['styles'] === [],
    'no teach sheet on My courses'         => !sheet('lms-learn'),
];

$GLOBALS['is_teacher'] = true;
foreach (['lms-teach', 'lms-teach-courses', 'lms-teach-course', 'lms-teach-outline'] as $route) {
    $out = page($route);
    $checks["$route: account layout"] = str_contains($out, 'class="acct"') && str_contains($out, 'class="acct-main"') && str_contains($out, '<div class="lms-t">PAGE</div>')
        && in_array('common/header.php', $GLOBALS['paths'], true) && in_array('common/footer.php', $GLOBALS['paths'], true);
}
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
