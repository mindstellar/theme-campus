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
 * What this request knows about its API reads: the bodies read, whether one failed on the server
 * side, and whether the failure was logged and said.
 *
 * @return array{seen:array<string,array<mixed>>,failed:bool,logged:bool,said:bool}
 */
function &campus_api_state(): array
{
    static $state = ['seen' => [], 'failed' => false, 'logged' => false, 'said' => false];

    return $state;
}

/**
 * Read one API route as the visitor. Returns the body on 200, otherwise null; the first
 * failure of a request is written to the error log.
 *
 * @param array<string,mixed> $query
 *
 * @return array<mixed>|null
 */
function campus_api(string $path, array $query = []): ?array
{
    $state = &campus_api_state();
    $key   = $path . '?' . http_build_query($query);
    if (isset($state['seen'][$key])) {
        return $state['seen'][$key];
    }
    $res = osc_api_get($path, $query);
    if (($res['status'] ?? 0) === 200 && is_array($res['body'] ?? null)) {
        return $state['seen'][$key] = $res['body'];
    }
    $status = (int) ($res['status'] ?? 0);
    // No answer, 429 or 5xx is the server's trouble; anything else is a missing record.
    if ($status === 0 || $status === 429 || $status >= 500) {
        $state['failed'] = true;
    }
    if (!$state['logged']) {
        $state['logged'] = true;
        error_log('campus: GET ' . $path . ' answered ' . $status);
    }

    return null;
}

/**
 * True when an API read in this request failed on the server side. Pages show a retry line for it instead of an empty state.
 */
function campus_api_failed(): bool
{
    return campus_api_state()['failed'];
}

/**
 * A quiet "could not load, try again" line, once per request, and only after an API read failed.
 */
function campus_api_error(bool $wrap = false): string
{
    $state = &campus_api_state();
    if ($state['said'] || !$state['failed']) {
        return '';
    }
    $state['said'] = true;

    $line = '<p class="api-error" role="status">' . osc_esc_html(__('We could not load this just now.', 'campus')) . ' <a href="">' . osc_esc_html(__('Try again', 'campus')) . '</a></p>';

    return $wrap ? '<div class="wrap">' . $line . '</div>' : $line;
}
