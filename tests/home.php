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
 * main.php: the home page prints the rows saved at "home" in order, the Continue strip takes the hero's
 * place for a signed-in student, an empty shop shows the hero and the empty panel only, a failed read
 * keeps the retry line, and a home page with no row gets the five sections once.
 * Usage:  php tests/home.php
 */

use mindstellar\widgets\WidgetStore;

define('CAMPUS_DIR', dirname(__DIR__));
define('ABS_PATH', __DIR__);
const CAMPUS_CARD_FIELDS = 'id,title,url,price,category,photos,product,rating';
$GLOBALS['in'] = false;
require_once __DIR__ . '/lib/stubs.php';
require_once __DIR__ . '/lib/sections.php';

function osc_is_web_user_logged_in(): bool
{
    return $GLOBALS['in'];
}
function osc_logged_user_name(): string
{
    return ' Jo<b> Ellis (demo)';
}
function osc_route_url(string $id, array $args = []): string
{
    return '/' . $id . '?a=1&b="2"';
}
function osc_current_web_theme_path(string $f): void
{
    echo '[' . $f . ']';
}
// The partials are other files' work; the page only has to ask for the right one.
function campus_catalogue_state(): array
{
    return [];
}
function campus_partial(string $file, array $vars): void
{
    echo '[partial:' . $file . ']';
}
require_once CAMPUS_DIR . '/inc/url.php';
require_once CAMPUS_DIR . '/inc/api.php';
require_once CAMPUS_DIR . '/sections.php';
campus_register_sections();

/** A shop of $total courses; null is an API that does not answer. */
function campus_shop(?int $total): void
{
    $GLOBALS['api'] = static function (string $path, array $q) use ($total): ?array {
        if ($total === null) {
            return null;
        }
        if ($path === 'categories') {
            return ['data' => $total > 0 ? [['name' => 'Data', 'slug' => 'data', 'listings_count' => $total]] : []];
        }
        $ids = $total > 0 ? range(1, min($total, (int) ($q['limit'] ?? 20))) : [];

        return ['data' => array_map(static fn (int $id): array => ['id' => $id, 'title' => 'Course ' . $id], $ids), 'meta' => ['total' => $total]];
    };
}

function campus_home(bool $in, string $strip): array
{
    $GLOBALS['in']      = $in;
    $GLOBALS['hookOut'] = ['lms_continue_learning' => $strip];
    $GLOBALS['hooks']   = [];
    campus_new_request();
    ob_start();
    (static function (): void {
        require CAMPUS_DIR . '/main.php';
    })();

    return [(string) ob_get_clean(), array_count_values($GLOBALS['hooks'])['lms_continue_learning'] ?? 0];
}

$types = static fn (): array => array_values(array_map(static fn (array $r): string => $r['s_type'], WidgetStore::rowsAt('home')));
$named = ['1_name' => 'Priya Raman', '1_line' => 'Spreadsheets'];
$at    = static fn (string $page, string $needle): int => ($pos = strpos($page, $needle)) === false ? -1 : $pos;

// Seeding: a home page with no row gets the five sections, once.
$checks = [];
campus_seed_home_sections();
$seeded = WidgetStore::$rows;
$checks['seeding: five rows in the default order'] = $types() === ['campus.hero', 'campus.featured', 'campus.catalogue', 'campus.teachers', 'campus.promise']
    && array_column($seeded, 'i_order') === ['0', '1', '2', '3', '4'];
$checks['seeding: each config is a JSON object with no hide switch'] = array_filter($seeded, static fn (array $r): bool => !str_starts_with($r['s_config'], '{') || str_contains($r['s_config'], '_enabled')) === [];
campus_seed_home_sections();
$checks['seeding: a second run adds nothing'] = WidgetStore::$rows === $seeded;
WidgetStore::home([['campus.promise', []]]);
campus_seed_home_sections();
$checks['seeding: a home page with a row is left alone'] = $types() === ['campus.promise'];
WidgetStore::home([['other.hero', []], ['other.grid', []]]);
campus_seed_home_sections();
$checks['seeding: rows left by another theme are kept, and the five follow them'] = $types() === ['other.hero', 'other.grid', 'campus.hero', 'campus.featured', 'campus.catalogue', 'campus.teachers', 'campus.promise']
    && array_column(WidgetStore::$rows, 'i_order') === ['0', '1', '2', '3', '4', '5', '6'];
WidgetStore::home([['core.rich_text', []]]);
campus_seed_home_sections();
$checks['seeding: a home page with only a text block is left alone'] = $types() === ['core.rich_text'];
WidgetStore::home([]);
campus_seed_home_sections();

// The seeded home page of a shop with courses.
campus_shop(9);
[$outPage, $outRuns] = campus_home(false, '<div class="lms-continue">X</div>');
[$inPage, $inRuns]   = campus_home(true, '<div class="lms-continue">X</div>');
[$emptyPage, $emptyRuns] = campus_home(true, '');

$checks += [
    'signed out: the hook does not run'          => $outRuns === 0,
    'signed out: no strip, the hero stays'       => !str_contains($outPage, 'lms-continue') && str_contains($outPage, 'class="hero"'),
    'signed in: the hook runs once'              => $inRuns === 1,
    'signed in: the strip is printed'            => str_contains($inPage, '<div class="lms-continue">X</div>'),
    'signed in: the greeting uses the first name, escaped, and replaces the hero' => str_contains($inPage, '<h1>Welcome back, Jo&lt;b&gt;</h1>') && !str_contains($inPage, 'class="hero"'),
    'signed in: the other sections stay under the strip' => $at($inPage, 'lms-continue') < $at($inPage, 'Featured courses') && str_contains($inPage, 'class="promise"'),
    'signed in: All my courses leads to My courses' => preg_match('/<a class="more" href="\/lms-learn\?a=1&amp;b=&quot;2&quot;">All my courses\[ico:arrow\]<\/a>/', $inPage) === 1,
    'signed in: the link sits before the strip'  => strpos($inPage, 'All my courses') < strpos($inPage, 'lms-continue'),
    'signed in with no courses: no link'         => !str_contains($emptyPage, 'All my courses'),
    'signed in with no courses: the hero stays'  => $emptyRuns === 1 && str_contains($emptyPage, 'class="hero"') && !str_contains($emptyPage, 'Welcome back'),
    'seeded page: hero, featured, all courses, promise; the unfilled teacher row is silent' => 0 < $at($outPage, 'class="hero"') && $at($outPage, 'class="hero"') < $at($outPage, 'Featured courses')
        && $at($outPage, 'Featured courses') < $at($outPage, 'Browse all courses') && $at($outPage, 'Browse all courses') < $at($outPage, 'class="promise"') && !str_contains($outPage, 'id="teachers"'),
    'the sections sit between the header and the footer' => $at($outPage, '[common/header.php]') === 0 && $at($outPage, '[common/header.php]') < $at($outPage, 'class="hero"') && $at($outPage, 'class="promise"') < $at($outPage, '[common/footer.php]'),
    'a shop with courses shows no empty panel and no retry line' => !str_contains($outPage, '[partial:empty.php]') && !str_contains($outPage, 'class="api-error"'),
];

// The owner's own order, with a hidden row and a type whose plugin is off.
WidgetStore::home([['campus.promise', []], ['campus.teachers', $named], ['gone.type', []], ['campus.featured', ['_enabled' => false]], ['campus.hero', ['title' => 'Mine']], ['campus.promise', []]]);
[$own] = campus_home(false, '');
$checks['rows print in the saved order'] = 0 < $at($own, 'class="promise"') && $at($own, 'class="promise"') < $at($own, 'id="teachers"') && $at($own, 'id="teachers"') < $at($own, '<h1>Mine</h1>')
    && $at($own, '<h1>Mine</h1>') < strrpos($own, 'class="promise"') && substr_count($own, 'class="promise"') === 2;
$checks['a hidden row is not printed']   = !str_contains($own, 'Featured courses');

WidgetStore::home([]);
[$bare] = campus_home(false, '');
$checks['no row at home: header and footer only'] = preg_replace('/\s+/', '', $bare) === '[common/header.php][common/footer.php]';

// An empty shop: the hero and the empty panel, nothing else.
WidgetStore::home([['campus.promise', []], ['campus.hero', []], ['campus.featured', []], ['campus.catalogue', []], ['campus.teachers', $named], ['core.rich_text', []]]);
$GLOBALS['widgetTypes']['core.rich_text'] = ['render' => static fn (): string => '<div class="osc-block">Words</div>'];
campus_shop(0);
[$none] = campus_home(false, '');
$checks['empty shop: the hero and the empty panel'] = str_contains($none, 'class="hero"') && $at($none, 'class="hero"') < $at($none, '[partial:empty.php]');
$checks['empty shop: no other section']  = !str_contains($none, 'class="promise"') && !str_contains($none, 'id="teachers"') && !str_contains($none, 'section-head') && !str_contains($none, 'osc-block') && !str_contains($none, 'Popular:');
[$noneIn] = campus_home(true, '<div class="lms-continue">X</div>');
$checks['empty shop, signed in with a course: the strip and the empty panel'] = !str_contains($noneIn, 'class="hero"') && str_contains($noneIn, 'lms-continue') && str_contains($noneIn, '[partial:empty.php]');

// A failed read is not an empty shop.
campus_shop(null);
[$down] = campus_home(false, '');
$checks['failed read: the hero and one retry line, no empty panel'] = str_contains($down, 'class="hero"') && substr_count($down, 'class="api-error"') === 1 && !str_contains($down, '[partial:empty.php]') && !str_contains($down, 'class="grid"');

// The customiser preview prints the drafted rows, each marked for picking.
campus_shop(9);
$GLOBALS['preview']     = true;
$GLOBALS['previewRows'] = [
    ['pk_i_id' => '0', 's_key' => 'draft-1', 's_type' => 'core.rich_text', 's_config' => '{}'],
    ['pk_i_id' => '7', 's_key' => '7', 's_type' => 'campus.promise', 's_config' => '{}'],
];
[$draft] = campus_home(false, '');
$checks['preview: the drafted rows replace the saved ones'] = !str_contains($draft, 'class="hero"') && str_contains($draft, '<section class="section" data-sec="7" data-sec-name="Promise row">');
$checks['preview: a text block is wrapped so it can be picked'] = str_contains($draft, '<div class="wrap" data-sec="draft-1" data-sec-name="Text block"><div class="osc-block">Words</div></div>');
$GLOBALS['preview']     = false;
$GLOBALS['previewRows'] = null;
WidgetStore::home([['core.rich_text', []]]);
[$live] = campus_home(false, '');
$checks['live: a text block prints as core made it'] = str_contains($live, '<div class="osc-block">Words</div>') && !str_contains($live, 'data-sec');

$failed = 0;
foreach ($checks as $what => $ok) {
    if (!$ok) {
        $failed++;
        echo 'FAIL  ' . $what . "\n";
    }
}
echo $failed === 0 ? 'PASS  ' . count($checks) . " cases\n" : "$failed failed\n";
exit($failed === 0 ? 0 : 1);
