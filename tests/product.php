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
 * item.php with its partials: text is escaped, the buy buttons follow stock and price, and the
 * item_detail hook runs once. A course prints its progress, what it includes, the free lesson link,
 * its teacher, student count and what you will learn, each only when ext.lms.course carries it.
 * Usage:  php tests/product.php
 */

define('CAMPUS_DIR', dirname(__DIR__));
define('ABS_PATH', __DIR__);
require_once CAMPUS_DIR . '/inc/url.php';
const CAMPUS_CARD_FIELDS = 'id,title,url,price,category,photos,product,rating';
$GLOBALS['listing'] = [];
$GLOBALS['hookOut']  = ['item_detail' => '<!--HOOK-->'];
$GLOBALS['teachers'] = [];
$GLOBALS['avatar']   = 'http://shop.test/up/ana.jpg?a=1&b=2';
require_once __DIR__ . '/lib/stubs.php';
require_once __DIR__ . '/lib/photo-helper.php';
require_once CAMPUS_DIR . '/inc/course.php';

function osc_sanitize_html($value)
{
    $value = preg_replace('#<script\b.*?</script>#is', '', (string) $value);

    return (string) preg_replace('#\son\w+\s*=\s*("[^"]*"|\'[^\']*\')#i', '', (string) $value);
}
/** As core's: blank lines make paragraphs; text that is already in a paragraph is left. */
function osc_autop($text)
{
    return str_contains((string) $text, '<p') ? $text : '<p>' . implode('</p><p>', preg_split('/\n\s*\n/', trim((string) $text)) ?: []) . '</p>';
}
function osc_item_id(): int
{
    return (int) ($GLOBALS['listing']['id'] ?? 0);
}
function osc_item(): array
{
    return ['pk_i_id' => osc_item_id()];
}
function osc_comments_enabled(): bool
{
    return true;
}
function osc_is_web_user_logged_in(): bool
{
    return false;
}
function osc_user_login_url(string $back = ''): string
{
    return '/login?re_url=' . rawurlencode($back);
}
function osc_base_url(bool $with = false): string
{
    return 'http://shop.test/';
}
function osc_search_url(array $q = []): string
{
    return '/search?' . http_build_query($q);
}
function campus_teacher(string $name): ?array
{
    return $GLOBALS['teachers'][mb_strtolower(trim($name))] ?? null;
}
function campus_asset(string $f): string
{
    return '/' . $f;
}
function campus_ratings_on(): bool
{
    return true;
}
function campus_icon(string $name, bool $small = false): string
{
    return '<svg class="ico"></svg>';
}
function campus_price(?array $price): string
{
    return '<span class="num">' . osc_esc_html($price['formatted'] ?? '') . '</span>';
}
function campus_money(string $amount, ?string $currency): string
{
    return '$' . $amount;
}
function campus_page_data_set(string $k, $v): void
{
}
function campus_page_item(array $l, int $i): array
{
    return [];
}
function campus_card(array $l, array $o = []): string
{
    return '<a class="card" href="' . osc_esc_html($l['url'] ?? '#') . '">' . osc_esc_html($l['title'] ?? '') . '</a>';
}
function osc_has_user_avatar(int $id): bool
{
    return $id === 7 && $GLOBALS['avatar'] !== null;
}
function osc_user_avatar_url(int $id, string $size): string
{
    return $id === 7 && $size === 'normal' ? $GLOBALS['avatar'] : '';
}
function campus_api(string $path, array $q = []): ?array
{
    $l = $GLOBALS['listing'];
    if ($path === 'listings/' . ($l['id'] ?? 0)) {
        return ['data' => $l];
    }
    if (str_ends_with($path, '/comments')) {
        return ['data' => [['rating' => 5, 'title' => '<b>Great</b>', 'body' => 'Loved it', 'author' => ['name' => 'Ann'], 'published_at' => '2026-10-01T10:00:00Z']], 'links' => ['next' => null]];
    }
    if (str_ends_with($path, '/related')) {
        return ['data' => [['id' => 9, 'title' => 'Other course', 'url' => '/other']]];
    }

    return null;
}
function osc_current_web_theme_path(string $file): void
{
    if ($file === '404.php') {
        echo '<!--404-->';

        return;
    }
    if ($file === 'common/header.php' || $file === 'common/footer.php') {
        return;
    }
    // As core does, include inside a function so a partial reads item.php's values as globals.
    (static function (string $path): void {
        require $path;
    })(CAMPUS_DIR . '/' . $file);
}
function campus_page(array $listing): string
{
    $GLOBALS['listing'] = $listing;
    $GLOBALS['hooks']   = [];
    ob_start();
    (static function (): void {
        require CAMPUS_DIR . '/item.php';
    })();

    return (string) ob_get_clean();
}

$base = [
    'id'          => 7,
    'title'       => 'Spreadsheets <script>alert(1)</script> "x"',
    'url'         => '/spreadsheets',
    'description' => '<p>Learn <b>formulas</b>.</p><script>alert(2)</script><img src=x onerror="alert(3)">',
    'price'       => ['amount' => '39', 'currency' => 'USD', 'formatted' => '$39'],
    'category'    => ['name' => 'Data', 'slug' => 'data', 'path' => []],
    'photos'      => [['id' => 1, 'preview' => '/p/a_preview.jpg', 'thumbnail' => '/p/a_thumb.jpg', 'normal' => '/p/a.jpg', 'sizes' => [
        ['name' => 'thumbnail', 'url' => '/p/a_thumb.jpg', 'width' => 480, 'height' => 270],
        ['name' => 'preview', 'url' => '/p/a_preview.jpg', 'width' => 960, 'height' => 540],
        ['name' => 'normal', 'url' => '/p/a.jpg', 'width' => 1600, 'height' => 900],
    ]]],
    'rating'      => ['average' => 4.7, 'count' => 212, 'distribution' => ['5' => 160, '4' => 40, '3' => 8, '2' => 2, '1' => 2]],
    'updated_at'  => '2026-10-05T10:00:00Z',
    'seller'      => ['id' => 7, 'name' => 'Priya <i>Raman</i>', 'url' => '/u/priya'],
    'product'     => ['variants' => [['id' => 70, 'options' => [], 'price' => '39', 'in_stock' => true]]],
];
$paid = campus_page($base);
$hookRuns = array_count_values($GLOBALS['hooks'])['item_detail'] ?? 0;

$out  = $base;
$out['product']['variants'][0]['in_stock'] = false;
$sold = campus_page($out);

$free = $base;
$free['price'] = ['amount' => '0', 'currency' => 'USD', 'formatted' => '$0'];
$free['product']['variants'][0]['price'] = '0';
$freePage = campus_page($free);

$multi = $base;
$multi['product'] = ['options' => [['name' => 'Plan', 'values' => ['Basic', 'Plus']]], 'variants' => [
    ['id' => 71, 'options' => ['Plan' => 'Basic'], 'price' => '39', 'in_stock' => true],
    ['id' => 72, 'options' => ['Plan' => 'Plus'], 'price' => '59', 'in_stock' => true],
]];
$multiPage = campus_page($multi);

$none = $base;
$none['product'] = ['variants' => []];
$nonePage = campus_page($none);

// A course at 0: with Sell online off there is no product member, with it on there are variants to pick.
$atZero = static function (array $facts, ?array $product) use ($free): string {
    $l = ['ext' => ['lms' => ['course' => ['is_course' => true, 'free' => true] + $facts]], 'product' => $product] + $free;
    if ($product === null) {
        unset($l['product']);
    }

    return campus_page($l);
};
$plans = ['options' => [['name' => 'Plan', 'values' => ['Alone', 'Group']]], 'variants' => [
    ['id' => 71, 'options' => ['Plan' => 'Alone'], 'price' => '0', 'in_stock' => true],
    ['id' => 72, 'options' => ['Plan' => 'Group'], 'price' => '0', 'in_stock' => false],
]];
$zeroPages = [];
foreach (['off' => null, 'on' => $free['product'], 'options' => $plans] as $sell => $product) {
    $zeroPages['Enrol for free ' . $sell]   = $atZero(['enrol_url' => '/learn/enrol'], $product);
    $zeroPages['Sign in to enrol ' . $sell] = $atZero([], $product);
}
// What is about buying: the buttons, the stock line, the option picker and any word of cart or checkout.
$shopTalk = static fn (string $html): bool => preg_match('/data-add|data-buy-now|data-stock|data-option|data-variants|of stock|sold out|cart|check ?out/i', substr($html, (int) strpos($html, '<div class="buybox-wrap">'), (int) strpos($html, 'course-body') - (int) strpos($html, '<div class="buybox-wrap">'))) === 1;

$missing = campus_page([]);

$course = static function (array $facts) use ($base): string {
    $l = $base;
    $l['ext'] = ['lms' => ['course' => ['is_course' => true] + $facts]];

    return campus_page($l);
};
$evil     = '/learn/enrol"><script>x</script>';
$lmsPaid  = $course(['free' => false, 'lessons' => 4]);
$lmsFree  = $course(['free' => true, 'enrol_url' => $evil]);
$lmsOut   = $course(['free' => true]);
$lmsIn    = $course(['free' => false, 'enrolled' => true, 'url' => '/learn/course/7?a=1&b="2"']);
$lmsCount = $course(['enrolled' => true, 'url' => '/learn/lesson/9', 'done' => 3, 'total' => 8, 'completed' => false]);
$lmsOver  = $course(['enrolled' => true, 'url' => '/learn/lesson/9', 'done' => 12, 'total' => 8, 'completed' => false]);
$lmsNone  = $course(['enrolled' => true, 'url' => '/learn/course/7', 'done' => 0, 'total' => 0, 'completed' => false]);
$lmsText  = $course(['enrolled' => true, 'url' => '/learn/course/7', 'done' => '<i>3</i>', 'total' => '8"', 'completed' => false]);
$lmsDone  = $course(['enrolled' => true, 'url' => '/learn/course/7?x="1"', 'done' => 8, 'total' => 8, 'completed' => true]);
$bar      = static fn (string $html): string => (string) substr($html, (int) strpos($html, 'data-buy-bar'));
$notCourse = $base;
$notCourse['ext'] = ['lms' => ['course' => ['is_course' => false]]];
$plainPage = campus_page($notCourse);

$facts = [
    'free' => false, 'lessons' => 21, 'quizzes' => 3, 'seconds' => 13200, 'certificate' => true, 'files' => 6,
    'teacher' => 'Priya <b>"R"</b>', 'students' => 1480, 'learn' => ['Tidy <i>data</i> & "tables"', '  ', 7, 'Write formulas', 'The <h1> tag and &lt;'],
    'preview_url' => 'http://shop.test/learn/lesson/3?a=1&b=2',
];
$full    = $course($facts);
$box     = static fn (string $html): string => (string) substr($html, (int) strpos($html, '<aside class="buybox"'), (int) strpos($html, '</aside>') - (int) strpos($html, '<aside class="buybox"'));
$bare    = $course(['free' => false]);
$noLink = $base;
$noLink['ext'] = ['lms' => ['course' => ['is_course' => true, 'free' => false]]];
unset($noLink['seller']['url']);
$unlinked = campus_page($noLink);
$thin    = $course(['lessons' => 1, 'quizzes' => 0, 'seconds' => 0, 'certificate' => false, 'students' => 1, 'learn' => 'x']);
$odd     = $course(['lessons' => '<i>9</i>', 'quizzes' => -2, 'seconds' => '60', 'certificate' => 'yes', 'students' => '<i>5</i>', 'teacher' => ['x'], 'learn' => [['x']]]);
$away    = $course(['preview_url' => 'https://evil.test/learn/lesson/3']);
$script  = $course(['preview_url' => 'javascript:alert(1)']);
$broken  = $course(['preview_url' => 'http://shop.test/learn"><script>x</script>']);
$near    = $course(['preview_url' => 'http://shop.test.evil.example/learn']);
$noPhoto = (static function () use ($base, $facts): string {
    $l = ['photos' => [], 'ext' => ['lms' => ['course' => ['is_course' => true] + $facts]]] + $base;

    return campus_page($l);
})();
$GLOBALS['teachers'] = ['priya <b>"r"</b>' => ['name' => 'Priya <b>"R"</b>', 'line' => 'Finance <i>analyst</i>', 'about' => "Twelve years of budgets.\nOne idea <u>at a time</u>.", 'photo' => 'http://shop.test/up/t.jpg?a=1&b="2"']];
$known   = $course($facts);
$GLOBALS['teachers'] = [];
$teacherAt = static fn (string $html): string => (string) substr($html, (int) strpos($html, 'id="teacher"'), 900);
$mine = ['teacher' => 'Ana <b>López</b>', 'teacher_url' => 'http://shop.test/learn/teacher/ana', 'teacher_headline' => 'Spanish <i>teacher</i>', 'teacher_about' => "I teach adults.\nShort lessons."] + $facts;
$ana  = $course($mine);
$GLOBALS['teachers'] = ['ana <b>lópez</b>' => ['name' => 'Ana', 'line' => 'Row line', 'about' => 'Row about', 'photo' => 'http://shop.test/row.jpg']];
$anaRow = $course($mine);
$GLOBALS['teachers'] = [];
$GLOBALS['avatar'] = null;
$anaNoPic = $course($mine);
$GLOBALS['avatar'] = 'javascript:alert(1)';
$anaBadPic = $course($mine);
$GLOBALS['avatar'] = 'http://shop.test/up/ana.jpg?a=1&b=2';
$awayTeacher = $course(['teacher_url' => 'https://evil.test/ana'] + $mine);
$learnAt = strpos($full, 'class="learn-box"');
$fullHook = strpos($full, '<!--HOOK-->');
$fullDesc = strpos($full, 'Learn <b>formulas</b>');

$blankLines = campus_page(['description' => "First part.\n\nSecond part."] + $base);
$count = static fn (string $html, string $needle): int => substr_count($html, $needle);
$hookAt = strpos($paid, '<!--HOOK-->');
$descAt = strpos($paid, 'Learn <b>formulas</b>');
$revAt  = strpos($paid, 'id="reviews"');

$checks = [
    'includes: lessons, time, quizzes, certificate, in the buy box' => str_contains($box($full), 'This course includes') && str_contains($box($full), '21 lessons') && str_contains($box($full), '3 h 40 min of video and reading') && str_contains($box($full), '<span class="inc inc-file" aria-hidden="true"></span>6 practice files') && str_contains($box($full), '3 short quizzes') && str_contains($box($full), 'Certificate when you finish'),
    'buy box photo: real widths, sized to the 360px column, loaded first' => preg_match('/<div class="buybox-media"><img src="\/p\/a_preview.jpg" srcset="\/p\/a_thumb.jpg 480w, \/p\/a_preview.jpg 960w, \/p\/a.jpg 1600w" sizes="\(min-width: 961px\) 360px, 100vw" width="960" height="540" alt="" loading="eager" decoding="async" fetchpriority="high">/', $full) === 1,
    'includes: printed once'                      => $count($full, 'This course includes') === 1,
    'includes: absent when the course has no fact' => !str_contains($bare, 'This course includes') && !str_contains($bare, 'class="includes"'),
    'includes: absent on a plain product'         => !str_contains($paid, 'class="includes"'),
    'includes: only the lines with a value'       => str_contains($box($thin), '1 lesson<') && !str_contains($thin, 'practice file') && !str_contains($thin, 'quiz') && !str_contains($thin, 'video and reading') && !str_contains($thin, 'Certificate'),
    'includes: values that are not numbers are left out' => !str_contains($odd, '<i>9</i>') && !str_contains($odd, 'class="includes"') && !str_contains($odd, '<i>5</i>'),
    'free lesson: a link on the image, escaped'   => preg_match('/<div class="buybox-media">.*?<a class="buybox-play" href="http:\/\/shop\.test\/learn\/lesson\/3\?a=1&amp;b=2">.*?Watch a free lesson.*?<\/a><\/div>/s', $full) === 1,
    'free lesson: absent without preview_url'     => !str_contains($bare, 'buybox-play') && !str_contains($paid, 'buybox-play'),
    'free lesson: an address on another site prints no link' => !str_contains($away, 'buybox-play') && !str_contains($away, 'evil.test'),
    'free lesson: a script address prints no link' => !str_contains($script, 'buybox-play') && !str_contains($script, 'javascript:'),
    'free lesson: an address with markup prints no link' => !str_contains($broken, 'buybox-play') && !str_contains($broken, '<script>x'),
    'free lesson: not shown to an enrolled student' => !str_contains($course(['enrolled' => true, 'url' => '/learn/course/7'] + $facts), 'buybox-play'),
    'free lesson: a look-alike host prints no link' => !str_contains($near, 'buybox-play'),
    'free lesson: a text link when there is no image' => !str_contains($noPhoto, 'buybox-media') && preg_match('/<a class="buybox-play-link" href="[^"]+">/', $noPhoto) === 1,
    'teacher: the course teacher, escaped, links to the block' => str_contains($full, 'Taught by <a href="#teacher">Priya &lt;b&gt;&quot;R&quot;&lt;/b&gt;</a>') && !str_contains($full, '<b>"R"</b>'),
    'teacher: the course teacher wins over the seller' => !str_contains($full, 'Raman'),
    'teacher: falls back to the seller'           => str_contains($bare, 'Taught by <a href="http://shop.test/u/priya">Priya &lt;i&gt;Raman&lt;/i&gt;</a>') && !str_contains($bare, 'id="teacher"'),
    'teacher: a seller without a link appears as text' => str_contains($unlinked, 'Taught by <b>Priya &lt;i&gt;Raman&lt;/i&gt;</b>'),
    'teacher block: name only without an entry'   => str_contains($full, 'id="teacher"') && str_contains($teacherAt($full), '<h3>Priya &lt;b&gt;&quot;R&quot;&lt;/b&gt;</h3>') && !str_contains($teacherAt($full), '<img') && !str_contains($teacherAt($full), 'class="role"'),
    'teacher block: photo, line and text of the entry, escaped' => str_contains($teacherAt($known), '<img src="http://shop.test/up/t.jpg?a=1&amp;b=&quot;2&quot;" alt="" width="120" height="120" loading="lazy"') && str_contains($teacherAt($known), '<p class="role">Finance &lt;i&gt;analyst&lt;/i&gt;</p>') && str_contains($teacherAt($known), 'One idea &lt;u&gt;at a time&lt;/u&gt;.') && !str_contains($known, '<u>at a time</u>'),
    'teacher block: absent on a plain product'    => !str_contains($paid, 'id="teacher"') && !str_contains($paid, 'Your teacher'),
    'teacher course: Taught by links to the teacher page' => str_contains($ana, 'Taught by <a href="http://shop.test/learn/teacher/ana">Ana &lt;b&gt;López&lt;/b&gt;</a>') && !str_contains($ana, 'href="#teacher"'),
    'teacher course: the block shows headline and about from the course, escaped' => str_contains($teacherAt($ana), '<h3>Ana &lt;b&gt;López&lt;/b&gt;</h3>') && str_contains($teacherAt($ana), '<p class="role">Spanish &lt;i&gt;teacher&lt;/i&gt;</p>') && str_contains($teacherAt($ana), "I teach adults.<br>\nShort lessons.") && !str_contains($ana, '<i>teacher</i>'),
    'teacher course: the seller\'s photo, escaped' => str_contains($teacherAt($ana), '<img src="http://shop.test/up/ana.jpg?a=1&amp;b=2" alt="" width="120" height="120"'),
    'teacher course: a link to all the teacher\'s courses' => str_contains($teacherAt($ana), '<a class="tp-link" href="http://shop.test/learn/teacher/ana">See all of Ana &lt;b&gt;López&lt;/b&gt;’s courses'),
    'teacher course: the home Teacher row is not used' => !str_contains($anaRow, 'Row line') && !str_contains($anaRow, 'row.jpg') && str_contains($anaRow, 'I teach adults.'),
    'teacher course: no photo when the seller has none or it is not a web address' => !str_contains($teacherAt($anaNoPic), '<img') && !str_contains($anaNoPic, 'javascript:') && !str_contains($teacherAt($anaBadPic), '<img') && str_contains($teacherAt($anaNoPic), 'See all of'),
    'teacher course: a link to another site is not followed' => !str_contains($awayTeacher, 'evil.test') && str_contains($awayTeacher, 'Taught by <a href="#teacher">') && !str_contains($awayTeacher, 'See all of'),
    'admin course: no teacher page link'         => !str_contains($full, 'See all of') && !str_contains($full, 'tp-link'),
    'students: the count, grouped'                => str_contains($full, 'class="students"') && str_contains($full, '1,480 students'),
    'students: one student'                       => str_contains($thin, '1 student<'),
    'students: absent without a count'            => !str_contains($bare, 'class="students"') && !str_contains($paid, 'class="students"') && !str_contains($odd, 'class="students"'),
    'learn: each line, escaped'                   => $learnAt !== false && str_contains($full, 'What you will learn') && str_contains($full, 'Tidy &lt;i&gt;data&lt;/i&gt; &amp; &quot;tables&quot;') && str_contains($full, 'Write formulas') && !str_contains($full, '<i>data</i>'),
    'learn: empty and odd lines are dropped'      => preg_match_all('/<li>/', substr($full, (int) $learnAt, (int) strpos($full, '</section>', (int) $learnAt) - (int) $learnAt)) === 3,
    'learn: code shows as typed'                  => str_contains($full, '<span>The &lt;h1&gt; tag and &amp;lt;</span>'),
    'learn: absent without lines'                 => !str_contains($bare, 'learn-box') && !str_contains($thin, 'learn-box') && !str_contains($odd, 'learn-box') && !str_contains($paid, 'learn-box'),
    'a course: learn, then the outline, then about' => $learnAt !== false && $fullHook !== false && $fullDesc !== false && $learnAt < $fullHook && $fullHook < $fullDesc && $fullDesc < strpos($full, 'id="teacher"') && strpos($full, 'id="teacher"') < strpos($full, 'id="reviews"'),
    'markup in the title is escaped'              => !str_contains($paid, '<script>alert(1)</script>') && str_contains($paid, '&lt;script&gt;alert(1)'),
    'a quote in the title cannot break out'       => !str_contains($paid, '<h1>Spreadsheets <script') && str_contains($paid, '&quot;x&quot;'),
    'the line under the title: whole sentences that fit, no ellipsis' => campus_product_summary('<p>One short sentence. A second one! ' . str_repeat('word ', 60) . 'end.</p>', 60) === 'One short sentence. A second one!',
    'a short description is the line as it is'    => campus_product_summary("<p>Learn <b>formulas</b>.</p>\n<p>Then charts.</p>") === 'Learn formulas. Then charts.',
    'list items and blocks keep a space between them' => campus_product_summary('<p>Paint <b>loose</b>.</p><ul><li>Brushes</li><li>Paper</li></ul><h2>Next</h2>') === 'Paint loose. Brushes Paper Next',
    'a first sentence that is too long is cut at a word, with an ellipsis' => campus_product_summary(str_repeat('word ', 60) . 'end.', 22) === 'word word word word…',
    'plain text with blank lines becomes paragraphs' => str_contains($blankLines, '<div class="prose"><p>First part.</p><p>Second part.</p></div>'),
    'script in the description is removed'        => !str_contains($paid, 'alert(2)'),
    'an event handler in the description is gone' => !str_contains($paid, 'onerror'),
    'allowed description markup stays'            => $descAt !== false,
    'seller name is escaped'                     => !str_contains($paid, '<i>Raman</i>') && str_contains($paid, '&lt;i&gt;Raman'),
    'a review title is escaped'                   => !str_contains($paid, '<b>Great</b>') && str_contains($paid, '&lt;b&gt;Great'),
    'the paid page shows the price'               => str_contains($paid, 'big-price') && str_contains($paid, '$39'),
    'Add to cart and Buy now are enabled'         => preg_match('/<button[^>]*data-add(?![\w-])(?![^>]*disabled)[^>]*>/', $paid) === 1 && preg_match('/<button[^>]*data-buy-now(?![^>]*disabled)[^>]*>/', $paid) === 1,
    'the band holds crumbs, title and rating'     => str_contains($paid, 'class="band"') && str_contains($paid, 'class="crumbs"') && str_contains($paid, '4.7'),
    'the phone bar is printed'                    => str_contains($paid, 'data-buy-bar'),
    'item_detail runs once'                       => $hookRuns === 1,
    'a plain product: item_detail between description and reviews' => $descAt !== false && $hookAt !== false && $revAt !== false && $descAt < $hookAt && $hookAt < $revAt,
    'out of stock disables Add to cart (both)'    => $count($sold, 'data-add') >= 2 && preg_match_all('/<button[^>]*data-add(?![\w-])[^>]*>/', $sold, $m1) > 0 && !array_filter($m1[0], static fn ($b) => !str_contains($b, 'disabled')),
    'out of stock disables Buy now'               => preg_match_all('/<button[^>]*data-buy-now[^>]*>/', $sold, $m2) > 0 && !array_filter($m2[0], static fn ($b) => !str_contains($b, 'disabled')),
    'price 0 still shows Add to cart'             => str_contains($freePage, 'data-add') && !str_contains($freePage, 'data-add disabled') && str_contains($freePage, '>Free<'),
    'a product with variants prints the picker'   => str_contains($multiPage, 'data-option="Plan"') && str_contains($multiPage, 'data-variants='),
    'a product without variants prints no picker' => !str_contains($paid, 'data-option='),
    'no variant at all disables the buttons'      => preg_match_all('/<button[^>]*data-add(?![\w-])[^>]*>/', $nonePage, $m3) > 0 && !array_filter($m3[0], static fn ($b) => !str_contains($b, 'disabled')),
    'related courses are listed'                  => str_contains($paid, 'Other course'),
    'only course purchases limit quantity'        => str_contains($lmsPaid, 'data-single-seat') && !str_contains($paid, 'data-single-seat'),
    'a paid course keeps Add to cart and Buy now' => str_contains($lmsPaid, 'data-buy-now') && str_contains($lmsPaid, 'Access starts as soon as your payment'),
    'a free course, signed in: Enrol for free'    => str_contains($lmsFree, 'Enrol for free') && !str_contains($lmsFree, 'data-add') && !str_contains($lmsFree, 'data-buy-now'),
    'the enrol form is a POST'                    => preg_match('/<form class="enrol-form" method="post"/', $lmsFree) === 1 && str_contains($lmsFree, 'name="course" value="7"'),
    'enrol_url is escaped'                        => !str_contains($lmsFree, '<script>x') && str_contains($lmsFree, '&quot;&gt;&lt;script&gt;x'),
    'the free note does not mention checkout'     => !str_contains($lmsFree, 'check out') && str_contains($lmsFree, 'No payment needed'),
    'a free course, signed out: sign in, back here' => str_contains($lmsOut, 'Sign in to enrol') && str_contains($lmsOut, '/login?re_url=%2Fspreadsheets') && !str_contains($lmsOut, '<form class="enrol-form"') && !str_contains($lmsOut, 'data-add'),
    'enrolled: Continue learning to url, escaped' => str_contains($lmsIn, 'Continue learning') && str_contains($lmsIn, 'href="/learn/course/7?a=1&amp;b=&quot;2&quot;"') && str_contains($lmsIn, '>Continue<'),
    'enrolled: no Add to cart or Buy now'         => !str_contains($lmsIn, 'data-add') && !str_contains($lmsIn, 'data-buy-now') && !str_contains($lmsIn, 'Enrol for free'),
    'enrolled, older plugin: the plain note'      => str_contains($lmsIn, 'You are enrolled</p>') && str_contains($bar($lmsIn), '<b>Enrolled</b>') && !str_contains($lmsIn, ' done') && !str_contains($lmsIn, 'Review lessons'),
    'enrolled: the box prints the counts'         => str_contains($lmsCount, 'You are enrolled · 3 of 8 done</p>') && str_contains($lmsCount, 'href="/learn/lesson/9"'),
    'enrolled: the phone bar prints the counts'   => str_contains($bar($lmsCount), '<b class="num">3 of 8</b><small>done</small>') && str_contains($bar($lmsCount), '>Continue<'),
    'enrolled: a count above the total is clamped' => str_contains($lmsOver, '8 of 8 done') && !str_contains($lmsOver, '12 of'),
    'enrolled: an empty outline has no counts'    => str_contains($lmsNone, 'You are enrolled</p>') && !str_contains($lmsNone, '0 of 0'),
    'enrolled: counts that are not numbers are left out' => !str_contains($lmsText, '<i>3</i>') && str_contains($lmsText, 'You are enrolled</p>'),
    'completed: the box says Completed'           => str_contains($lmsDone, 'Completed</p>') && !str_contains($lmsDone, 'You are enrolled') && !str_contains($lmsDone, 'Continue learning'),
    'completed: Review lessons to url, escaped'   => preg_match('/<a class="btn btn-lg btn-block" href="\/learn\/course\/7\?x=&quot;1&quot;">Review lessons<\/a>/', $lmsDone) === 1,
    'completed: the phone bar says so'            => str_contains($bar($lmsDone), '<b>Completed</b>') && str_contains($bar($lmsDone), '>Review<') && !str_contains($bar($lmsDone), '>Continue<'),
    'not a course: the box is today\'s'           => str_contains($plainPage, 'data-add') && !str_contains($plainPage, 'enrol-form') && !str_contains($plainPage, 'Continue learning'),
    'no plugin: the box is today\'s'              => !str_contains($paid, 'enrol-form') && str_contains($paid, 'data-buy-now'),
    'the phone bar follows the state'             => str_contains($lmsFree, 'buy-bar') && substr_count($lmsFree, 'enrol-form') === 2 && !preg_match('/class="buy-bar".*data-add/s', $lmsFree),
    'a course at 0: one button in the box and one in the bar, Sell online on or off' => array_filter($zeroPages, static fn (string $html, string $label): bool => substr_count($html, trim((string) preg_replace('/ \w+$/', '', $label))) !== 2, ARRAY_FILTER_USE_BOTH) === [],
    'a course at 0: nothing about stock, options or the cart' => array_keys(array_filter($zeroPages, $shopTalk)) === [],
    'a paid course with options keeps its picker' => $shopTalk($multiPage) && str_contains($multiPage, 'data-option="Plan"'),
    'a missing course answers 404 page'           => !str_contains($missing, 'class="band"'),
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
