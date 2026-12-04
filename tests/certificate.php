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
 * The certificate route is a focus layout (no site header or footer, body cert-body), the check
 * route keeps the site frame, and css/certificate.css is queued on those two routes only.
 * Usage:  php tests/certificate.php
 */

define('CAMPUS_DIR', dirname(__DIR__));
define('ABS_PATH', __DIR__);
$GLOBALS['route']  = '';
$GLOBALS['paths']  = [];
$GLOBALS['sheets'] = [];
require_once __DIR__ . '/lib/stubs.php';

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
function campus_account_nav(string $current): string
{
    return '[nav]';
}
function campus_asset(string $file): string
{
    $GLOBALS['sheets'][] = $file;

    return $file;
}
function osc_add_hook(string $hook, string $fn, int $priority = 10): void
{
}

require_once CAMPUS_DIR . '/inc/learn.php';

/** @return array{html:string,paths:array<int,string>,hooks:array<int,string>,sheets:array<int,string>} */
function campus_render(string $route): array
{
    $GLOBALS['route']  = $route;
    $GLOBALS['paths']  = [];
    $GLOBALS['hooks']  = [];
    $GLOBALS['sheets'] = [];
    campus_enqueue_learn();
    ob_start();
    (static function (): void {
        require CAMPUS_DIR . '/custom.php';
    })();

    return ['html' => (string) ob_get_clean(), 'paths' => $GLOBALS['paths'], 'hooks' => $GLOBALS['hooks'], 'sheets' => $GLOBALS['sheets']];
}

$sheet = campus_render('lms-learn-certificate');
$check = campus_render('lms-learn-check');

$checks = [
    'certificate: no site header'        => !in_array('common/header.php', $sheet['paths'], true),
    'certificate: no site footer'        => !in_array('common/footer.php', $sheet['paths'], true),
    'certificate: document head is kept' => in_array('common/head.php', $sheet['paths'], true),
    'certificate: body has cert-body'    => str_contains($sheet['html'], '<body class="cert-body">'),
    'certificate: page file is printed'  => str_contains($sheet['html'], '[page]'),
    'certificate: footer hook runs'      => in_array('footer', $sheet['hooks'], true),
    'certificate: document is closed'    => str_contains($sheet['html'], '</body>') && str_contains($sheet['html'], '</html>'),
    'certificate: its sheet is queued'   => in_array('css/certificate.css', $sheet['sheets'], true),
    'check: site header'                 => in_array('common/header.php', $check['paths'], true),
    'check: site footer'                 => in_array('common/footer.php', $check['paths'], true),
    'check: no cert-body'                => !str_contains($check['html'], 'cert-body'),
    'check: page file is printed'        => str_contains($check['html'], '[page]'),
    'check: the sheet is queued'         => in_array('css/certificate.css', $check['sheets'], true),
];
foreach (['lms-learn', 'lms-learn-course', 'lms-learn-lesson', 'campus-order', ''] as $route) {
    $other = campus_render($route);
    $checks['route "' . $route . '": no certificate sheet'] = !in_array('css/certificate.css', $other['sheets'], true);
    $checks['route "' . $route . '": no cert-body']         = !str_contains($other['html'], 'cert-body');
}
$checks['lesson: still a focus layout'] = str_contains(campus_render('lms-learn-lesson')['html'], '<body class="learn-body">');

$failed = 0;
foreach ($checks as $what => $ok) {
    if (!$ok) {
        $failed++;
        echo 'FAIL  ' . $what . "\n";
    }
}
echo $failed === 0 ? 'PASS  ' . count($checks) . " cases\n" : "$failed failed\n";
exit($failed === 0 ? 0 : 1);
