<?php
/*
 * This file is part of Campus, a Shopclass (Mindstellar) theme.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 *
 * Distributed under the GNU General Public License v3.0 or later. See LICENSE.
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

if (!defined('ABS_PATH')) {
    exit('Direct access is not allowed.');
}

/**
 * An address on this site's own origin as a path ("/oc-content/..."); anything else unchanged.
 */
function campus_site_path(string $url): string
{
    $url = trim($url);
    if (!function_exists('osc_base_url') || preg_match('#^https?://#i', $url) !== 1) {
        return $url;
    }
    $base = (string) osc_base_url();
    $path = (string) parse_url($base, PHP_URL_PATH);
    if ($base === '' || stripos($url, $base) !== 0) {
        return $url;
    }
    $short = rtrim($path, '/') . '/' . ltrim(substr($url, strlen($base)), '/');

    return preg_match('#^/(?![/\\\\])#', $short) === 1 && !preg_match('/[\x00-\x20\x7f"<>\\\\]/', $short) ? $short : $url;
}

/**
 * A stored site path as a full address on the current origin; any other value unchanged.
 */
function campus_absolute_url(string $url): string
{
    if (!function_exists('osc_base_url') || preg_match('#^/(?![/\\\\])#', $url) !== 1) {
        return $url;
    }
    $parts = parse_url((string) osc_base_url());
    if (empty($parts['scheme']) || empty($parts['host'])) {
        return $url;
    }

    return $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '') . $url;
}

/**
 * A link target the owner typed: an http(s) address or a path on this site, else ''.
 * A site path comes back as a full address.
 */
function campus_safe_url(string $url): string
{
    $url = trim($url);

    return preg_match('#^(https?://|/(?![/\\\\]))#i', $url) === 1 && !preg_match('/[\x00-\x20\x7f"<>\\\\]/', $url) ? campus_absolute_url($url) : '';
}

/**
 * An image address the owner picked: an http(s) address or a path on this site, else ''.
 * A site path comes back as a full address.
 */
function campus_safe_image(string $url): string
{
    $url = trim($url);

    return preg_match('#^(https?://|/(?![/\\\\]))#i', $url) === 1 && !preg_match('/[\x00-\x20"<>\\\\]/', $url) ? campus_absolute_url($url) : '';
}

function campus_home_url(): string
{
    return function_exists('osc_home_url') ? osc_home_url() : osc_base_url();
}

function campus_language_field(): string
{
    return function_exists('osc_language_field') ? osc_language_field() : '';
}
