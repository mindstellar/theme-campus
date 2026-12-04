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
 * common/head.php prints the signed-in user's id for the cart script, and an empty value for a guest.
 * Usage:  php tests/head.php
 */

declare(strict_types=1);

define('ABS_PATH', '/');
define('CAMPUS_DIR', dirname(__DIR__));
define('CAMPUS_URL', 'http://school.test/oc-content/themes/campus/');
require_once __DIR__ . '/lib/stubs.php';

$GLOBALS['user'] = 0;

class WebThemes
{
    public static function getInstance(): self
    {
        return new self();
    }
    public function getCurrentThemePath(): string
    {
        return CAMPUS_DIR . '/';
    }
}
function osc_head(): void
{
}
function osc_logged_user_id(): int
{
    return $GLOBALS['user'];
}
function osc_current_web_theme_url(string $file = ''): string
{
    return CAMPUS_URL . $file;
}
function osc_assets_url(string $file = ''): string
{
    return 'http://school.test/oc-includes/assets/' . $file;
}
function osc_current_web_theme_path(string $file): void
{
}
function campus_page_data(): array
{
    return [];
}
function campus_hero_photo(): ?array
{
    return null;
}
function campus_is_preview(): bool
{
    return false;
}

function campus_head(int $user): string
{
    $GLOBALS['user'] = $user;
    ob_start();
    (static function (): void {
        require CAMPUS_DIR . '/common/head.php';
    })();

    return (string) ob_get_clean();
}

$checks = [
    'a signed-in user\'s id is printed' => str_contains(campus_head(42), '<meta name="campus-user" content="42">'),
    'a guest gets an empty value'       => str_contains(campus_head(0), '<meta name="campus-user" content="">'),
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
