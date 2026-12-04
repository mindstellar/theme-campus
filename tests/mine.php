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
 * custom.php: My courses (lms-learn) is printed inside the account layout with its menu entry lit,
 * other custom routes get no account menu, and the lesson route still has no site header. Core sends
 * an account route to user-custom.php, which hands My courses to custom.php and the rest to core.
 * Usage:  php tests/mine.php
 */

define('CAMPUS_DIR', dirname(__DIR__));
define('ABS_PATH', __DIR__);
$GLOBALS['route'] = '';
$GLOBALS['paths'] = [];
require_once __DIR__ . '/lib/stubs.php';
require_once CAMPUS_DIR . '/inc/account.php';

function campus_route_is(string $id): bool
{
    return $GLOBALS['route'] === $id;
}
function __get(string $k): string
{
    return 'x.php';
}
function osc_current_web_theme_path(string $f): void
{
    $GLOBALS['paths'][] = $f;
    echo '[' . $f . ']';
}
function osc_render_file(): void
{
    echo '<div class="lms-mine">PAGE</div>';
}
function osc_locale_text_direction(): string
{
    return 'ltr';
}
function campus_scheme(): string
{
    return 'light';
}
function campus_html_attrs(): string
{
    return '';
}
function campus_icon(string $name, bool $small = false): string
{
    return '[ico:' . $name . ($small ? ':sm' : '') . ']';
}
function osc_account_nav_items(): array
{
    return [
        ['name' => 'Gift cards', 'url' => '/gifts', 'class' => 'opt_gifts'],
        ['name' => 'Orders', 'url' => '/orders', 'class' => 'opt_billing_orders'],
        ['name' => 'My <b>courses</b>', 'url' => '/learn?a=1&b=2', 'class' => 'opt_lms'],
        ['name' => 'Log out', 'url' => '/logout', 'class' => 'opt_logout'],
    ];
}

function osc_gui_custom_heading(): string
{
    return 'Wish list';
}
function osc_page_title(): string
{
    return 'Shop';
}
function osc_gui_view(string $view, string $content, array $opts = []): void
{
    echo '[core:' . basename($content) . ':' . $opts['heading'] . ':' . $opts['title'] . ']';
}

function campus_render(string $route, string $file = 'custom.php'): string
{
    $GLOBALS['route'] = $route;
    $GLOBALS['paths'] = [];
    $GLOBALS['template'] = $file;
    ob_start();
    (static function (): void {
        require CAMPUS_DIR . '/' . $GLOBALS['template'];
    })();

    return (string) ob_get_clean();
}

$mine      = campus_render('lms-learn');
$minePaths = $GLOBALS['paths'];
$course    = campus_render('lms-learn-course');
$other     = campus_render('campus-order');
$lesson    = campus_render('lms-learn-lesson');
$lessonPaths = $GLOBALS['paths'];

$viaAccount   = campus_render('lms-learn', 'user-custom.php');
$otherAccount = campus_render('wishlist', 'user-custom.php');

$acctAt = strpos($mine, '<div class="acct">');
$navAt  = strpos($mine, '<nav class="acct-nav"');
$h1At   = strpos($mine, '<h1>');
$pageAt = strpos($mine, '<div class="lms-mine">PAGE</div>');
$footAt = strpos($mine, '[common/footer.php]');
preg_match_all('/<a[^>]*aria-current="page"[^>]*>(.*?)<\/a>/', $mine, $lit);

$checks = [
    'My courses: site header and footer'      => $minePaths === ['common/header.php', 'common/footer.php'],
    'My courses: inside .wrap > .acct'        => preg_match('/<div class="wrap">\s*<div class="acct">/', $mine) === 1,
    'My courses: the account menu is printed' => $navAt !== false && str_contains($mine, 'href="/orders"'),
    'My courses: only its entry is current'   => count($lit[0]) === 1 && str_contains($lit[0][0], 'href="/learn?a=1&amp;b=2"') && str_contains($lit[0][0], 'class="on"'),
    'My courses: each known entry has its icon' => str_contains($mine, '[ico:receipt:sm]Orders') && str_contains($mine, '[ico:cap:sm]My ') && str_contains($mine, '[ico:logout:sm]Log out'),
    'My courses: a plugin entry gets the default icon' => str_contains($mine, '[ico:gear:sm]Gift cards'),
    'My courses: the entry name is escaped'   => !str_contains($mine, '<b>courses</b>') && str_contains($mine, 'My &lt;b&gt;courses'),
    'My courses: an h1 names the page'        => $h1At !== false && substr_count($mine, '<h1') === 1 && str_contains($mine, '<h1>My courses</h1>'),
    'My courses: menu, heading, page, footer in order' => $acctAt !== false && $pageAt !== false && $footAt !== false && $acctAt < $navAt && $navAt < $h1At && $h1At < $pageAt && $pageAt < $footAt,
    'My courses: the layout is closed before the footer' => substr_count(substr($mine, 0, (int) $footAt), '<div') === substr_count(substr($mine, 0, (int) $footAt), '</div>'),
    'course page: no account menu'            => !str_contains($course, 'acct-nav') && str_contains($course, 'PAGE'),
    'another route: no account menu'          => !str_contains($other, 'acct-nav') && !str_contains($other, 'class="acct"') && str_contains($other, 'PAGE'),
    'another route: header and footer'        => str_contains($other, '[common/header.php]') && str_contains($other, '[common/footer.php]'),
    'account route: My courses is the same page' => $viaAccount === $mine,
    'account route: another page is left to core' => $otherAccount === '[core:user-custom-content.php:Wish list:Wish list — Shop]',
    'lesson: still no site header or footer'  => !in_array('common/header.php', $lessonPaths, true) && !in_array('common/footer.php', $lessonPaths, true),
    'lesson: no account menu'                 => !str_contains($lesson, 'acct-nav') && str_contains($lesson, 'learn-body'),
];
$failed = 0;
foreach ($checks as $what => $ok) {
    if (!$ok) {
        $failed++;
        echo 'FAIL  ' . $what . "\n";
    }
}
echo $failed === 0 ? 'PASS  ' . count($checks) . " cases\n" : "$failed failed\n";
exit($failed === 0 ? 0 : 1);
