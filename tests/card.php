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
 * campus_card(): markup in a title is escaped, price 0 prints the Free tag and no price, stars show
 * only when the site has ratings, and a listing with no photo prints the placeholder. A course card adds
 * the teacher and the lessons line from ext.lms.course; a plain product has neither.
 * Usage:  php tests/card.php
 */

define('CAMPUS_DIR', dirname(__DIR__));
$GLOBALS['ratings_on'] = true;
require_once __DIR__ . '/lib/stubs.php';
require_once __DIR__ . '/lib/photo-helper.php';

function campus_ratings_on(): bool
{
    return $GLOBALS['ratings_on'];
}
function campus_icon(string $name, bool $small = false): string
{
    return '<svg class="ico"></svg>';
}
function campus_price(?array $price): string
{
    return '<span class="num">' . ($price['formatted'] ?? '') . '</span>';
}
function osc_base_url(bool $with = false): string
{
    return 'http://shop.test/';
}
require_once CAMPUS_DIR . '/inc/course.php';
require_once CAMPUS_DIR . '/common/card.php';

$rated = ['rating' => ['average' => 4.7, 'count' => 212]];
$paid  = campus_card(['title' => 'Excel', 'url' => '/excel', 'price' => ['amount' => '39', 'formatted' => '€39']] + $rated);
$free  = campus_card(['title' => 'Spanish', 'url' => '/spanish', 'price' => ['amount' => '0', 'formatted' => '€0']]);
$evil  = campus_card(['title' => '<script>alert(1)</script> & "x"', 'url' => '/x']);
$bare  = campus_card(['title' => 'No photo', 'url' => '/n']);
$photo = campus_card(['title' => 'Mug', 'url' => '/mug', 'photos' => [['preview' => '/p/m_preview.jpg', 'thumbnail' => '/p/m_thumbnail.jpg', 'sizes' => [
    ['name' => 'thumbnail', 'url' => '/p/m_thumbnail.jpg', 'width' => 480, 'height' => 270],
    ['name' => 'preview', 'url' => '/p/m_preview.jpg', 'width' => 960, 'height' => 540],
]]]], ['eager' => true]);
$lazy = campus_card(['title' => 'Mug', 'url' => '/mug', 'photos' => [['sizes' => [['name' => 'thumbnail', 'url' => '/p/"x".jpg', 'width' => 480, 'height' => 270]]]]]);
$old  = campus_card(['title' => 'Old', 'url' => '/o', 'photos' => [['preview' => '/p/o_preview.jpg', 'thumbnail' => '/p/o_thumbnail.jpg']]]);
$GLOBALS['ratings_on'] = false;
$off = campus_card(['title' => 'Excel', 'url' => '/excel'] + $rated);
$GLOBALS['ratings_on'] = true;
$none = campus_card(['title' => 'Unrated', 'url' => '/u', 'rating' => ['average' => 0, 'count' => 0]]);

$lms    = static fn (array $facts): array => ['title' => 'Excel', 'url' => '/excel', 'ext' => ['lms' => ['course' => $facts]]];
$course = campus_card($lms(['is_course' => true, 'teacher' => 'Priya <b>"R"</b>', 'lessons' => 21, 'seconds' => 13200]) + $rated);
$short  = campus_card($lms(['is_course' => true, 'lessons' => 1, 'seconds' => 0]));
$blank  = campus_card($lms(['is_course' => true, 'teacher' => '  ', 'lessons' => 0, 'seconds' => 600]));
$odd    = campus_card($lms(['is_course' => true, 'teacher' => ['x'], 'lessons' => '<i>9</i>', 'seconds' => '60']));
$notOne = campus_card($lms(['is_course' => false, 'teacher' => 'Ghost', 'lessons' => 5]));
$mine   = ['is_course' => true, 'teacher' => 'Ana <b>López</b>', 'teacher_url' => 'http://shop.test/learn/teacher/ana', 'lessons' => 20, 'seconds' => 21600];
$split  = campus_card($lms($mine) + $rated + ['price' => ['amount' => '39', 'formatted' => '€39']]);
$away   = campus_card($lms(['teacher_url' => 'https://evil.test/learn/teacher/ana'] + $mine));
$noName = campus_card($lms(['teacher' => ''] + $mine));
$nested = static fn (string $html): bool => preg_match('~<a\b[^>]*>(?:(?!</a>).)*<a\b~s', $html) === 1;
/** How many whole stars and half stars a rating lights. */
function campus_lit(float $rating): array
{
    $row = campus_stars_row($rating, '');

    return [substr_count($row, 'ico sm on') - substr_count($row, 'class="half"'), substr_count($row, 'class="half"')];
}
$byAt   = strpos($course, 'class="by"');
$metaAt = strpos($course, 'class="meta"');

$checks = [
    'a course card names the teacher, escaped'    => str_contains($course, '<span class="by">Priya &lt;b&gt;&quot;R&quot;&lt;/b&gt;</span>') && !str_contains($course, '<b>"R"'),
    'a course card prints lessons and length'     => str_contains($course, '<span class="meta">21 lessons · 3 h 40 min</span>'),
    'teacher, rating, lessons, price in order'    => $byAt !== false && $metaAt !== false && $byAt < strpos($course, 'class="rating"') && strpos($course, 'class="rating"') < $metaAt,
    'one lesson, no length: "1 lesson" alone'     => str_contains($short, '<span class="meta">1 lesson</span>'),
    'no teacher and no lesson: neither line'      => !str_contains($blank, 'class="by"') && !str_contains($blank, 'class="meta"'),
    'facts that are not text or numbers are left out' => !str_contains($odd, 'class="by"') && !str_contains($odd, 'class="meta"') && !str_contains($odd, '<i>9</i>'),
    'a product that is not a course has neither'  => !str_contains($notOne, 'Ghost') && !str_contains($notOne, 'class="meta"'),
    'a plain product has neither'                 => !str_contains($paid, 'class="by"') && !str_contains($paid, 'class="meta"'),
    'markup in a title is escaped'                => !str_contains($evil, '<script>') && str_contains($evil, '&lt;script&gt;'),
    'a quote in a title cannot break out'         => !str_contains($evil, '& "x"'),
    'price 0 prints the Free tag'                 => str_contains($free, 'tag-free') && str_contains($free, '>Free<'),
    'price 0 prints no price'                     => !str_contains($free, 'class="price"') && !str_contains($free, '€0'),
    'a paid course prints its price, no tag'      => str_contains($paid, '€39') && !str_contains($paid, 'tag-free'),
    'ratings on: score and count show'            => str_contains($paid, 'class="rating"') && str_contains($paid, '4.7') && str_contains($paid, '(212'),
    '4.7 lights four stars and half of the fifth' => substr_count($paid, '<svg class="ico sm on"') === 5 && substr_count($paid, '<span class="half"><svg class="ico sm" aria-hidden="true"><use href="#i-star"/></svg><svg class="ico sm on"') === 1 && substr_count($paid, '<use ') === 6,
    'the halves: 4.2 is four, 4.3 four and a half, 4.8 five' => [campus_lit(4.2), campus_lit(4.3), campus_lit(4.74), campus_lit(4.8), campus_lit(0.2)] === [[4, 0], [4, 1], [4, 1], [5, 0], [0, 0]],
    'ratings off: no rating block'                => !str_contains($off, 'rating') && !str_contains($off, 'stars'),
    'no reviews yet: no rating block'             => !str_contains($none, 'class="rating"'),
    'no photo prints the placeholder'             => str_contains($bare, 'card-none') && !str_contains($bare, '<img'),
    'a photo prints no placeholder'               => !str_contains($photo, 'card-none') && str_contains($photo, '<img'),
    'the photo lists its real widths'             => str_contains($photo, 'srcset="/p/m_thumbnail.jpg 480w, /p/m_preview.jpg 960w"') && str_contains($photo, 'width="960" height="540"'),
    'the first cards load eagerly, the rest lazily' => str_contains($photo, 'loading="eager"') && str_contains($lazy, 'loading="lazy"'),
    'a photo URL is escaped in the markup'        => !str_contains($lazy, '"x"') && str_contains($lazy, '&quot;x&quot;'),
    'a photo with no sizes prints the placeholder' => str_contains($old, 'card-none') && !str_contains($old, '<img'),
    'a teacher course card has two separate links' => str_starts_with($split, '<article class="card card-split">') && substr_count($split, '<a ') === 2 && substr_count($split, '</a>') === 2 && !$nested($split),
    'the title link goes to the course, the name to the teacher page' => str_contains($split, '<h3><a href="/excel">Excel</a></h3>') && str_contains($split, 'Taught by <a href="http://shop.test/learn/teacher/ana">Ana &lt;b&gt;López&lt;/b&gt;</a>') && !str_contains($split, '<b>López'),
    'a teacher course card keeps rating, lessons and price' => str_contains($split, 'class="rating"') && str_contains($split, '<span class="meta">20 lessons · 6 h</span>') && str_contains($split, '€39'),
    'a teacher link on another site is not followed' => str_starts_with($away, '<a class="card"') && !str_contains($away, 'evil.test') && str_contains($away, '<span class="by">'),
    'a teacher link without a name makes no split card' => str_starts_with($noName, '<a class="card"'),
    'an admin course card is one link as before' => str_starts_with($course, '<a class="card" href="/excel"') && substr_count($course, '<a ') === 1 && !$nested($course),
    'the whole card is one link to the course'    => str_starts_with($paid, '<a class="card" href="/excel"') && substr_count($paid, '<a ') === 1,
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
