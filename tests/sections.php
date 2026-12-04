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
 * The home page sections: the five types and their fields, the hero's fallbacks and highlight, where
 * featured courses come from, the teacher row and campus_teacher(), and escaping.
 * Usage:  php tests/sections.php
 */

use mindstellar\widgets\WidgetStore;

define('CAMPUS_DIR', dirname(__DIR__));
define('ABS_PATH', __DIR__);
const CAMPUS_CARD_FIELDS = 'id,title';
require_once __DIR__ . '/lib/stubs.php';
require_once __DIR__ . '/lib/sections.php';
require_once CAMPUS_DIR . '/inc/url.php';
require_once CAMPUS_DIR . '/inc/api.php';
require_once CAMPUS_DIR . '/inc/course.php';
require_once CAMPUS_DIR . '/common/catalogue.php';
require_once CAMPUS_DIR . '/sections.php';

$checks = [];
$evil   = '<script>alert(1)</script> & "x"';
$safe   = '&lt;script&gt;alert(1)&lt;/script&gt; &amp; &quot;x&quot;';
$topics = ['data' => [
    ['name' => 'Data <b>', 'slug' => 'data', 'listings_count' => 3],
    ['name' => 'Empty topic', 'slug' => 'none', 'listings_count' => 0],
    ['name' => 'Design', 'slug' => 'design', 'listings_count' => 2],
]];
/** Listings 1..9 exist; 3 and 5 are marked as featured unless $marked is false. */
$shop = static function (bool $marked = true) use ($topics): callable {
    return static function (string $path, array $q) use ($marked, $topics): ?array {
        if ($path === 'categories') {
            return $topics;
        }
        $all = array_map(static fn (int $id): array => ['id' => $id, 'title' => 'Course ' . $id], range(9, 1));
        if (isset($q['ids'])) {
            $want = array_map('intval', explode(',', (string) $q['ids']));
            $all  = array_values(array_filter($all, static fn (array $l): bool => in_array($l['id'], $want, true)));
        }
        if (isset($q['premium'])) {
            $all = $marked ? array_values(array_filter($all, static fn (array $l): bool => in_array($l['id'], [3, 5], true))) : [];
        }

        return ['data' => array_slice($all, 0, (int) ($q['limit'] ?? 20)), 'meta' => ['total' => count($all)]];
    };
};
$cards = static function (string $html): array {
    preg_match_all('/\[card:(\d+)\]/', $html, $m);

    return array_map('intval', $m[1]);
};
$GLOBALS['api'] = $shop();
campus_new_request();

// The five types.
campus_register_sections();
$types  = $GLOBALS['widgetTypes'];
$fields = static fn (string $id): array => array_column($types[$id]['fields'] ?? [], 'type', 'name');
$teacherFields = ['title' => 'text', 'text' => 'text'];
for ($n = 1; $n <= 6; $n++) {
    $teacherFields += [$n . '_name' => 'text', $n . '_line' => 'text', $n . '_about' => 'textarea', $n . '_photo' => 'image'];
}
$translated = static fn (string $id): array => array_values(array_column(array_filter($types[$id]['fields'], static fn (array $f): bool => !empty($f['translate'])), 'name'));
$checks['the five types register']         = array_keys($types) === ['campus.hero', 'campus.featured', 'campus.catalogue', 'campus.teachers', 'campus.promise'];
$checks['each sits at home in the Campus group'] = array_unique(array_map(static fn (array $t): string => $t['group'] . '@' . implode(',', $t['locations']), array_values($types))) === ['Campus@home'];
$checks['hero fields']                     = $fields('campus.hero') === ['title' => 'text', 'text' => 'textarea', 'image' => 'image', 'image_alt' => 'text', 'popular' => 'checkbox', 'course' => 'number'];
$checks['hero texts are per language']     = $translated('campus.hero') === ['title', 'text', 'image_alt'];
$checks['featured fields']                 = $fields('campus.featured') === ['title' => 'text', 'text' => 'text', 'source' => 'select', 'ids' => 'text', 'count' => 'number'];
$checks['featured sources']                = array_keys(campus_featured_sources()) === ['premium', 'newest', 'picked'] && array_column($types['campus.featured']['fields'], 'default', 'name')['source'] === 'premium';
$checks['catalogue fields']                = $fields('campus.catalogue') === ['title' => 'text', 'count' => 'number'];
$checks['teacher fields for six teachers'] = $fields('campus.teachers') === $teacherFields;
$checks['a teacher name is one text for every language'] = !in_array('1_name', $translated('campus.teachers'), true) && in_array('1_line', $translated('campus.teachers'), true) && in_array('1_about', $translated('campus.teachers'), true);
$checks['promise has no field']            = $types['campus.promise']['fields'] === [];
$checks['the registered callable prints the section'] = str_contains(($types['campus.promise']['render'])([], []), 'class="promise"');

// Hero.
$hero = campus_render_section('hero', [], []);
$checks['hero: empty fields fall back to the theme text']  = str_contains($hero, 'Practical courses, taught by people who <span class="hl">do the work.</span></h1>') && str_contains($hero, 'Short lessons, practice files and a certificate when you finish.');
$checks['hero: no photo falls back to the bundled one']    = str_contains($hero, 'src="/theme/img/hero-1200.webp"') && str_contains($hero, 'A student follows a lesson');
$checks['hero: popular topics are those with a course']    = str_contains($hero, 'Popular:') && str_contains($hero, '<a href="/search?sCategory=data">Data &lt;b&gt;</a>') && !str_contains($hero, 'Empty topic');
$checks['hero: no preview attributes on the live page']    = !str_contains($hero, 'data-sec') && !str_contains($hero, 'data-field');
$own = campus_render_section('hero', ['title' => 'Learn *by doing* ' . $evil, 'text' => $evil, 'image' => '/oc-content/uploads/h.jpg', 'image_alt' => $evil, 'popular' => 0], []);
$checks['hero: the stars become the highlight after escaping'] = str_contains($own, '<h1>Learn <span class="hl">by doing</span> ' . $safe . '</h1>');
$checks['hero: text and alt are escaped']                  = !str_contains($own, '<script>') && str_contains($own, '<p class="hero-lead">' . $safe . '</p>') && str_contains($own, 'alt="' . $safe . '"');
$checks['hero: a site path photo comes out as a full address'] = str_contains($own, 'src="http://school.test/oc-content/uploads/h.jpg"') && !str_contains($own, 'hero-1200.webp');
$checks['hero: popular switched off']                      = !str_contains($own, 'Popular:');
$checks['hero: stars inside a tag stay text']              = str_contains(campus_hero_title_html('<i title="*x*">'), '&lt;i title=&quot;<span class="hl">x</span>&quot;&gt;');
$bad = campus_render_section('hero', ['image' => 'javascript:alert(1)'], []);
$checks['hero: a photo that is not a web address is dropped'] = !str_contains($bad, 'javascript:') && str_contains($bad, 'hero-1200.webp');
$checks['hero: the head is told which photo to preload'] = campus_hero_photo() === ['src' => '/theme/img/hero-1200.webp', 'srcset' => '/theme/img/hero-800.webp 800w, /theme/img/hero-1200.webp 1200w', 'sizes' => '(min-width: 961px) 46vw, 92vw']
    && (campus_render_section('hero', ['image' => '/oc-content/uploads/h.jpg'], []) !== '') && campus_hero_photo() === ['src' => 'http://school.test/oc-content/uploads/h.jpg'];
$checks['hero: no card without a course, or for a product with no outline'] = !str_contains($hero, 'hero-card') && !str_contains(campus_render_section('hero', ['course' => 7], []), 'hero-card');
$GLOBALS['outline'] = [7 => ['title' => 'Sheets <b>', 'sections' => [
    ['title' => 'Too short', 'rows' => [['type' => 'lesson', 'title' => 'One', 'seconds' => 60], ['type' => 'quiz', 'title' => 'Quiz', 'seconds' => 0], ['type' => 'quiz', 'title' => 'Quiz 2', 'seconds' => 0]]],
    ['title' => 'Formulas <i>', 'rows' => [['type' => 'lesson', 'title' => 'IF <u>', 'seconds' => 720], ['type' => 'quiz', 'title' => 'Quiz', 'seconds' => 0], ['type' => 'lesson', 'title' => 'Lookups', 'seconds' => 840], ['type' => 'lesson', 'title' => 'Pivots', 'seconds' => 0], ['type' => 'lesson', 'title' => 'Fourth', 'seconds' => 60]]],
]]];
$card = campus_render_section('hero', ['course' => '7'], []);
$checks['hero: the card names the course and the first section with three lessons, escaped'] = str_contains($card, '<div class="hero-card" aria-hidden="true">') && str_contains($card, '<span class="hero-card-kick">Sheets &lt;b&gt; · Section 2</span>') && str_contains($card, '<b class="hero-card-title">Formulas &lt;i&gt;</b>');
$checks['hero: its three rows are that section\'s first three lessons, with their lengths'] = preg_match('~<ol>\s*<li class="is-done"><span>IF &lt;u&gt;</span><span>12 min</span></li>\s*<li class="is-now"><span>Lookups</span><span>14 min</span></li>\s*<li><span>Pivots</span><span></span></li>\s*</ol>~', $card) === 1;
$checks['hero: no card for a course with no section of three lessons'] = !str_contains(campus_render_section('hero', ['course' => 8], []), 'hero-card');
campus_home_strip(true);
$checks['hero: nothing when the Continue strip shows']     = campus_render_section('hero', [], []) === '';
campus_home_strip(false);

// Featured courses.
$feat = campus_render_section('featured', ['title' => $evil, 'source' => 'picked', 'ids' => '7, 2,99,7 ,x,-4,5', 'count' => 4], []);
$checks['featured: a title holding a script is escaped']  = !str_contains($feat, '<script>') && str_contains($feat, '<h2>' . $safe . '</h2></div>');
$checks['featured: a line of text under the title, escaped'] = str_contains(campus_render_section('featured', ['text' => $evil], []), '<h2>Featured courses</h2><p>' . $safe . '</p>');
$checks['featured picked: typed order, unknown and repeated numbers dropped'] = $cards($feat) === [7, 2, 5];
$checks['featured: the first grid is the page data items'] = ($GLOBALS['pageData']['items'] ?? null) === [7, 2, 5];
$checks['featured picked: at most eight']                 = campus_picked_ids('1,2,3,4,5,6,7,8,9,10') === [1, 2, 3, 4, 5, 6, 7, 8] && count($cards(campus_render_section('featured', ['source' => 'picked', 'ids' => '1,2,3,4,5,6,7,8,9'], []))) === 8;
$checks['featured picked: nothing typed prints nothing']  = campus_render_section('featured', ['source' => 'picked', 'ids' => ' '], []) === '';
$checks['featured premium: the marked courses']           = $cards(campus_render_section('featured', ['source' => 'premium'], [])) === [5, 3];
$checks['featured: default title, no source means premium'] = str_contains($default = campus_render_section('featured', [], []), '<h2>Featured courses</h2>') && $cards($default) === [5, 3];
$checks['featured newest: count kept between 4 and 8']    = $cards(campus_render_section('featured', ['source' => 'newest', 'count' => 50], [])) === [9, 8, 7, 6, 5, 4, 3, 2]
    && $cards(campus_render_section('featured', ['source' => 'newest', 'count' => 1], [])) === [9, 8, 7, 6];
$GLOBALS['api'] = $shop(false);
campus_new_request();
$checks['featured premium: none marked falls back to the newest'] = $cards(campus_render_section('featured', ['source' => 'premium', 'count' => 4], [])) === [9, 8, 7, 6];

// All courses.
$GLOBALS['api'] = $shop();
campus_new_request();
$cat = campus_render_section('catalogue', ['title' => $evil, 'count' => 5], []);
$checks['catalogue: title escaped, real counts']  = str_contains($cat, '<h2>' . $safe . '</h2><p>9 courses in 2 topics.</p>');
$checks['catalogue: topic chips with an All chip'] = str_contains($cat, 'aria-current="true">All<small>9</small>') && str_contains($cat, 'href="/search?sCategory=design">Design<small>2</small>') && !str_contains($cat, 'Empty topic');
$checks['catalogue: the newest, and a link to all'] = $cards($cat) === [9, 8, 7, 6, 5] && str_contains($cat, '<a class="more" href="/search">See all courses</a>');
$GLOBALS['api'] = static fn (string $path, array $q): ?array => null;
campus_new_request();
$checks['catalogue: a failed read prints the retry line only'] = (static fn (string $out): bool => str_contains($out, 'class="api-error"') && substr_count($out, '<') === 6 && !str_contains($out, '<section'))(campus_render_section('catalogue', [], []));
$GLOBALS['api'] = $shop();
campus_new_request();

// Topic links for the Explore menu and the footer.
$checks['topic links: only topics with a course, fullest first'] = campus_topic_links() === [['label' => 'Data <b>', 'url' => '/search?sCategory=data'], ['label' => 'Design', 'url' => '/search?sCategory=design']];
$GLOBALS['api'] = static fn (string $path, array $q): ?array => ['data' => [['name' => 'Few', 'slug' => 'few', 'listings_count' => 1], ['name' => 'None', 'slug' => 'none', 'listings_count' => 0], ['name' => 'Many', 'slug' => 'many', 'listings_count' => 8]]];
campus_new_request();
$checks['topic links: the order follows the counts, and none with no course'] = array_column(campus_topic_links(), 'label') === ['Many', 'Few'];
$GLOBALS['api'] = $shop();
campus_new_request();

// Teacher row.
$GLOBALS['staff'] = $staff = [
    'title' => '', 'text' => $evil,
    '1_name' => ' Priya Raman ', '1_line' => 'Spreadsheets', '1_about' => 'Fifteen years of spreadsheets.', '1_photo' => 'https://cdn.test/priya.jpg',
    '2_name' => '', '2_line' => 'Nobody', '2_photo' => 'https://cdn.test/nobody.jpg',
    '3_name' => $evil, '3_line' => $evil, '3_photo' => 'data:image/png;base64,AAAA',
    '4_name' => 'Émile Zed', '4_photo' => '/oc-content/uploads/e.jpg',
];
$row = campus_render_section('teachers', $staff, []);
$checks['teachers: the row, default title, escaped text'] = str_contains($row, '<section class="section section-alt" id="teachers">') && str_contains($row, '<h2>Meet your teachers</h2><p>' . $safe . '</p>');
$checks['teachers: an entry without a name is skipped']   = substr_count($row, 'class="teacher"') === 3 && !str_contains($row, 'Nobody') && !str_contains($row, 'nobody.jpg');
$checks['teachers: lazy round photo with its size']       = str_contains($row, '<img src="https://cdn.test/priya.jpg" alt="" width="132" height="132" loading="lazy" decoding="async">');
$checks['teachers: name and line, no link']               = preg_match('~<b>Priya Raman</b>\s*<span>Spreadsheets</span>~', $row) === 1 && !str_contains($row, '<a ');
$checks['teachers: names and lines are escaped']          = !str_contains($row, '<script>') && str_contains($row, '<b>' . $safe . '</b>');
$checks['teachers: a photo that is not http(s) or a site path prints no img'] = substr_count($row, '<img') === 2 && !str_contains($row, 'data:image') && str_contains($row, '<span class="teacher-ph" aria-hidden="true">&lt;</span>');
$checks['teachers: all unnamed prints nothing']           = campus_render_section('teachers', ['title' => 'Staff', '1_line' => 'x', '2_photo' => 'https://cdn.test/a.jpg'], []) === '';

// campus_teacher(): read from the saved Teacher row.
WidgetStore::home([['campus.teachers', ['_enabled' => false, '1_name' => 'Hidden Teacher']], ['campus.hero', []], ['campus.teachers', $staff]]);
$found = campus_teacher('  priya raman ');
$checks['campus_teacher: found without case or outer spaces'] = $found === ['name' => 'Priya Raman', 'line' => 'Spreadsheets', 'about' => 'Fifteen years of spreadsheets.', 'photo' => 'https://cdn.test/priya.jpg'];
$checks['campus_teacher: a name stored with entities matches the name as typed'] = (static function (): bool {
    WidgetStore::home([['campus.teachers', ['1_name' => 'Marsh &amp; Lee', '1_line' => 'Law']]]);
    campus_home_rows(true);
    $hit = campus_teacher('marsh & lee');
    WidgetStore::home([['campus.teachers', ['_enabled' => false, '1_name' => 'Hidden Teacher']], ['campus.hero', []], ['campus.teachers', $GLOBALS['staff']]]);
    campus_home_rows(true);

    return ($hit['line'] ?? '') === 'Law';
})();
$checks['campus_teacher: accents fold with case']         = (campus_teacher('ÉMILE ZED')['photo'] ?? '') === 'http://school.test/oc-content/uploads/e.jpg';
$checks['campus_teacher: an unknown or empty name answers null'] = campus_teacher('Someone Else') === null && campus_teacher('  ') === null;
$checks['campus_teacher: a hidden row is not read']       = campus_teacher('Hidden Teacher') === null;
WidgetStore::home([]);
$checks['campus_teacher: the rows are read once a request'] = campus_teacher('Priya Raman') !== null;

// Customiser preview.
$GLOBALS['preview'] = true;
$pre = campus_render_section('hero', [], ['s_key' => 'new"1', 'pk_i_id' => '0']);
$checks['preview: the section and its texts are marked']  = str_contains($pre, 'data-sec="new&quot;1" data-sec-name="Hero"') && str_contains($pre, '<h1 data-field="title" data-default="Practical courses, taught by people who *do the work.*">');
$checks['preview: an unfilled teacher row stays pickable'] = str_contains(campus_render_section('teachers', [], ['pk_i_id' => '4']), 'data-sec="4"');
$checks['preview: featured with no course stays pickable'] = str_contains(campus_render_section('featured', ['source' => 'picked'], ['pk_i_id' => '5']), 'data-sec="5"');
$GLOBALS['preview'] = false;

$failed = 0;
foreach ($checks as $what => $ok) {
    if (!$ok) {
        $failed++;
        echo 'FAIL  ' . $what . "\n";
    }
}
echo $failed === 0 ? 'PASS  ' . count($checks) . " cases\n" : "$failed failed\n";
exit($failed === 0 ? 0 : 1);
