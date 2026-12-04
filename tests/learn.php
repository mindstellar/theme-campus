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
 * custom.php: the LMS lesson route prints no site header or footer and has learn-body; any other
 * custom route keeps both.
 * Usage:  php tests/learn.php
 */

define('CAMPUS_DIR', dirname(__DIR__));
define('ABS_PATH', __DIR__);
$GLOBALS['route'] = '';
$GLOBALS['paths'] = [];
$GLOBALS['file']  = 'x.php';
require_once __DIR__ . '/lib/stubs.php';

function campus_route_is(string $id): bool
{
    return $GLOBALS['route'] === $id;
}
function __get(string $k): string
{
    return $GLOBALS['file'];
}
function osc_current_web_theme_path(string $f): void
{
    $GLOBALS['paths'][] = $f;
    echo '[' . $f . ']';
}
function osc_render_file(): void
{
    echo '[page]';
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

function campus_render(string $route): string
{
    $GLOBALS['route'] = $route;
    $GLOBALS['paths'] = [];
    $GLOBALS['hooks'] = [];
    ob_start();
    (static function (): void {
        require CAMPUS_DIR . '/custom.php';
    })();

    return (string) ob_get_clean();
}

$lesson = campus_render('lms-learn-lesson');
$other  = campus_render('campus-order');
$lessonPaths = $GLOBALS['paths'];
campus_render('campus-order');
$otherPaths = $GLOBALS['paths'];
campus_render('lms-learn-lesson');
$lessonPaths = $GLOBALS['paths'];
$lessonHooks = $GLOBALS['hooks'];

$checks = [
    'lesson: no site header'         => !in_array('common/header.php', $lessonPaths, true),
    'lesson: no site footer'         => !in_array('common/footer.php', $lessonPaths, true),
    'lesson: document head is kept'  => in_array('common/head.php', $lessonPaths, true),
    'lesson: body has learn-body'    => str_contains($lesson, '<body class="learn-body">'),
    'lesson: page file is printed'   => str_contains($lesson, '[page]'),
    'lesson: footer hook runs'       => in_array('footer', $lessonHooks, true),
    'lesson: document is closed'     => str_contains($lesson, '</body>') && str_contains($lesson, '</html>'),
    'other route: site header'       => in_array('common/header.php', $otherPaths, true),
    'other route: site footer'       => in_array('common/footer.php', $otherPaths, true),
    'other route: no learn-body'     => !str_contains($other, 'learn-body'),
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
