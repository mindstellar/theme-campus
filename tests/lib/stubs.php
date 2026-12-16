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
 * Stand-ins for the core helpers the theme tests share. osc_run_hook() records each hook in
 * $GLOBALS['hooks'] and prints $GLOBALS['hookOut'][name] when a test sets it.
 */

$GLOBALS['hooks']   ??= [];
$GLOBALS['hookOut'] ??= [];

function osc_home_url(): string
{
    return '/es/';
}
function osc_language_field(): string
{
    return '<input type="hidden" name="lang" value="es">';
}
function osc_esc_html($text = ''): string
{
    // As core's: an entity that is there already stays.
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8', false);
}
function __(string $text, string $domain = ''): string
{
    return $text;
}
function _e(string $text, string $domain = ''): void
{
    echo $text;
}
function _n(string $one, string $many, int $n, string $domain = ''): string
{
    return $n === 1 ? $one : $many;
}
function osc_run_hook(string $name, ...$args): void
{
    $GLOBALS['hooks'][] = $name;
    echo $GLOBALS['hookOut'][$name] ?? '';
}
function osc_current_user_locale(): string
{
    return 'en_US';
}
function osc_enqueue_style(string $handle, string $url = ''): void
{
}
function osc_register_script(string $handle, string $url): void
{
}
function osc_enqueue_script(string $handle): void
{
}
