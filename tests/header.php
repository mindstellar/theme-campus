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
 * common/header.php: the announcement bar prints the owner's line as text above the header,
 * and nothing while the setting is empty. The phone search icon opens the header search field,
 * and a signed-in visitor gets the account menu with core's entries as text.
 * Usage:  php tests/header.php
 */

declare(strict_types=1);

define('ABS_PATH', '/');
define('CAMPUS_DIR', dirname(__DIR__));
require_once CAMPUS_DIR . '/inc/url.php';
require_once __DIR__ . '/lib/stubs.php';

$GLOBALS['settings'] = [];
$GLOBALS['user']     = null;

function osc_settings_text_value(string $key, string $section = 'osclass', ?string $locale = null): string
{
    return (string) ($GLOBALS['settings'][$section][$key] ?? '');
}
function osc_is_search_page(): bool
{
    return false;
}
function osc_is_web_user_logged_in(): bool
{
    return $GLOBALS['user'] !== null;
}
function osc_logged_user_name(): string
{
    return (string) $GLOBALS['user'];
}
function osc_account_nav_items($options = null, bool $grouped = true): array
{
    return [
        ['name' => 'Your <b>orders</b>', 'url' => '/orders?a=1&b=2', 'class' => 'opt_billing_orders'],
        ['name' => 'Log out', 'url' => '/logout', 'class' => 'opt_logout'],
    ];
}
function osc_locale_text_direction(): string
{
    return 'ltr';
}
function osc_base_url(bool $withIndex = false): string
{
    return 'http://school.test/';
}
function osc_search_url(array $query = []): string
{
    return '/search';
}
function osc_users_enabled(): bool
{
    return true;
}
function osc_user_registration_enabled(): bool
{
    return true;
}
function osc_user_login_url(): string
{
    return '/login';
}
function osc_register_account_url(): string
{
    return '/register';
}
function osc_show_flash_message(): void
{
}
function osc_current_web_theme_path(string $file): void
{
    echo '[' . $file . ']';
}
function campus_explore(): array
{
    return [];
}
function campus_scheme(): string
{
    return '';
}
function campus_html_attrs(): string
{
    return '';
}
function campus_is_full_width(): bool
{
    return false;
}
function campus_logo(): string
{
    return '[logo]';
}
function campus_icon(string $name, bool $small = false): string
{
    return '[ico:' . $name . ']';
}
require_once CAMPUS_DIR . '/inc/text.php';

function campus_header(string $announcement): string
{
    $GLOBALS['settings'] = ['campus' => ['announcement' => $announcement]];
    ob_start();
    (static function (): void {
        require CAMPUS_DIR . '/common/header.php';
    })();

    return (string) ob_get_clean();
}

$GLOBALS['user'] = 'éva <i>x</i>';
$signedIn        = campus_header('');
$GLOBALS['user'] = '';
$noName          = campus_header('');
$GLOBALS['user'] = null;

$evil  = campus_header('<script>alert(1)</script> & "x"');
$plain = campus_header('  Enrolment closes on Friday. ');
$none  = campus_header('   ');

$checks = [
    'the search carries the current language once' => substr_count($plain, 'name="lang" value="es"') === 1,
    'the line prints above the header, as text'   => str_contains($evil, '<div class="announce"><div class="wrap">&lt;script&gt;alert(1)&lt;/script&gt; &amp; &quot;x&quot;</div></div>') && !str_contains($evil, '<script>alert'),
    'it sits before the site header'              => strpos($plain, 'class="announce"') < strpos($plain, '<header class="site-header"'),
    'outer spaces are dropped'                    => str_contains($plain, '<div class="wrap">Enrolment closes on Friday.</div>'),
    'an empty setting prints no bar'              => !str_contains($none, 'class="announce"') && str_contains($none, '<header class="site-header"'),
    'signed out: Log in and Sign up, no account menu' => str_contains($plain, '>Log in</a>') && str_contains($plain, '>Sign up</a>') && !str_contains($plain, 'data-acct'),
    'signed in: the account menu, no Log in'          => str_contains($signedIn, '<details class="acct-menu" data-acct>') && !str_contains($signedIn, '>Log in</a>'),
    'the avatar is the name\'s first letter, upper case' => str_contains($signedIn, '<span class="avatar" aria-hidden="true">É</span>'),
    'the name prints as text'                         => str_contains($signedIn, '<p class="acct-name">éva &lt;i&gt;x&lt;/i&gt;</p>'),
    'each core entry is a link, as text'              => str_contains($signedIn, '<a href="/orders?a=1&amp;b=2">Your &lt;b&gt;orders&lt;/b&gt;</a>') && str_contains($signedIn, '<a href="/logout">Log out</a>'),
    'no name: a ? avatar and no name line'            => str_contains($noName, '<span class="avatar" aria-hidden="true">?</span>') && !str_contains($noName, 'acct-name'),
    'the phone search icon opens the header field' => preg_match('#<a class="icon-btn header-menu-btn" href="\#campus-search" aria-controls="campus-search" aria-expanded="false" data-search-toggle#', $plain) === 1 && str_contains($plain, '<form class="header-search nocsrf" id="campus-search"'),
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
