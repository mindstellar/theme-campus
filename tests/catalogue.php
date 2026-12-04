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
 * The Free price filter: only price 0 listings stay, paged by the site's page size, and the query never sends price_max.
 * The line under an empty grid names the reason: an empty topic, a price filter, or a search with no match.
 * Usage:  php tests/catalogue.php
 */

define('CAMPUS_DIR', dirname(__DIR__));
const CAMPUS_CARD_FIELDS = 'id,title,url,price';

function osc_default_results_per_page_at_search(): int
{
    return 4;
}
function osc_search_url(array $q = []): string
{
    return '/search?' . http_build_query($q);
}
function osc_is_admin_user_logged_in(): bool
{
    return $GLOBALS['admin'] ?? false;
}
function osc_route_admin_url(string $id): string
{
    return $GLOBALS['lmsRoute'] ?? '';
}
function osc_admin_base_url(bool $index = false): string
{
    return '/oc-admin/index.php';
}
function osc_page_title(): string
{
    return 'Fern <b>hill</b>';
}
function osc_users_enabled(): bool
{
    return true;
}
function osc_user_registration_enabled(): bool
{
    return true;
}
function osc_is_web_user_logged_in(): bool
{
    return false;
}
function osc_register_account_url(): string
{
    return '/register';
}
function osc_contact_url(): string
{
    return '/contact';
}
require_once __DIR__ . '/lib/stubs.php';
require_once CAMPUS_DIR . '/common/catalogue.php';

/** The line search.php prints under an empty grid. */
function campus_none(array $state, ?array $cat): string
{
    ob_start();
    campus_partial('empty-line.php', ['campus_state' => $state + ['slug' => '', 'q' => '', 'price' => '', 'sort' => '', 'page' => 1], 'campus_cat' => $cat]);

    return (string) ob_get_clean();
}

$row  = static fn (int $id, $amount): array => ['id' => $id, 'price' => ['amount' => $amount]];
$rows = [$row(1, 0), $row(2, '0'), $row(3, 0.0), $row(4, '0.00'), $row(5, 0), $row(6, 5), $row(7, null), ['id' => 8], 'junk', $row(9, '12.50')];
$res  = ['data' => $rows, 'meta' => ['total' => 99, 'pages' => 9]];
$ids  = static fn (array $r): array => array_column($r['data'], 'id');

$one   = campus_catalogue_free($res, 1);
$two   = campus_catalogue_free($res, 2);
$three = campus_catalogue_free($res, 3);
$empty = campus_catalogue_free(['data' => [$row(6, 5)]], 1);

$base  = ['slug' => '', 'q' => '', 'price' => '', 'sort' => '', 'page' => 3];
$free  = campus_catalogue_query(['price' => 'free'] + $base);
$paid  = campus_catalogue_query(['price' => 'paid'] + $base);
$any   = campus_catalogue_query($base);

$topic    = campus_none(['slug' => 'data'], ['slug' => 'data', 'name' => 'Data <b>"x"</b>']);
$shop = static function (bool $admin, string $route): string {
    $GLOBALS['admin']    = $admin;
    $GLOBALS['lmsRoute'] = $route;
    ob_start();
    campus_partial('empty.php', []);

    return (string) ob_get_clean();
};
$shopVisitor = $shop(false, '/oc-admin/index.php?page=plugins&route=lms-courses');
$shopLms     = $shop(true, '/oc-admin/index.php?page=plugins&route=lms-courses&a="1"');
$shopPlain   = $shop(true, '');
$priced   = campus_none(['slug' => 'data', 'price' => 'free'], ['slug' => 'data', 'name' => 'Data']);
$searched = campus_none(['q' => 'zzz'], null);
$inTopic  = campus_none(['slug' => 'data', 'q' => 'zzz'], ['slug' => 'data', 'name' => 'Data']);

$checks = [
    'an empty topic says so, name escaped'        => str_contains($topic, 'No courses in Data &lt;b&gt;&quot;x&quot;&lt;/b&gt; yet.') && !str_contains($topic, '<b>"x"'),
    'an empty topic links to all courses'         => str_contains($topic, 'href="/search?"') && str_contains($topic, 'See all courses') && !str_contains($topic, 'No courses match'),
    'an empty shop names the school, escaped'     => str_contains($shopVisitor, 'Fern &lt;b&gt;hill&lt;/b&gt; has not published a course yet') && str_contains($shopVisitor, 'ghost-grid'),
    'an empty shop shows a visitor no admin hint' => !str_contains($shopVisitor, 'admin-hint') && !str_contains($shopVisitor, 'oc-admin'),
    'an admin is led to the LMS Courses screen'   => str_contains($shopLms, 'admin-hint') && str_contains($shopLms, 'href="/oc-admin/index.php?page=plugins&amp;route=lms-courses&amp;a=&quot;1&quot;"') && str_contains($shopLms, 'LMS'),
    'an admin without the plugin goes to the admin' => str_contains($shopPlain, 'admin-hint') && str_contains($shopPlain, 'href="/oc-admin/index.php"') && !str_contains($shopPlain, 'LMS'),
    'a price filter offers to clear it'           => str_contains($priced, 'No courses match.') && str_contains($priced, 'Clear the price filter') && !str_contains($priced, 'yet.'),
    'a search with no match offers all courses'   => str_contains($searched, 'No courses match.') && str_contains($searched, 'See all courses'),
    'a search inside a topic is a search'         => str_contains($inTopic, 'No courses match.') && !str_contains($inTopic, 'yet.'),
    'only price 0 rows stay, in order'            => $ids($one) === [1, 2, 3, 4],
    'page 2 holds the rest'                       => $ids($two) === [5],
    'a page past the end is empty'                => $ids($three) === [],
    'total counts the free rows, not the answer'  => $one['meta']['total'] === 5,
    'pages follow the site page size'             => $one['meta']['pages'] === 2,
    'no free rows: one empty page'                => $empty['data'] === [] && $empty['meta'] === ['total' => 0, 'pages' => 1],
    'free asks for the cheapest first'            => $free['sort'] === 'price' && $free['order'] === 'asc',
    'free reads the first 50'                     => $free['limit'] === 50 && $free['page'] === 1,
    'free sends no price limits'                  => !isset($free['price_max']) && !isset($free['price_min']),
    'paid starts at one whole unit'               => $paid['price_min'] === 1 && !isset($paid['price_max']),
    'paid keeps the page and page size'           => $paid['page'] === 3 && $paid['limit'] === 4,
    'no price filter sends no price limits'       => !isset($any['price_min']) && !isset($any['price_max']),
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
