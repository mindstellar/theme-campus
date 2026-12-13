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

/** The LMS teacher pages. */
const CAMPUS_TEACH_ROUTES = ['lms-teach', 'lms-teach-courses', 'lms-teach-course', 'lms-teach-outline'];

/** True on one of the LMS teacher pages. */
function campus_is_teach_route(): bool
{
    foreach (CAMPUS_TEACH_ROUTES as $route) {
        if (campus_route_is($route)) {
            return true;
        }
    }

    return false;
}

/** The account layout and the teacher sheet, on the teacher pages only. */
function campus_enqueue_teach_styles(): void
{
    if (campus_is_teach_route()) {
        osc_enqueue_style('campus-account', campus_asset('css/account.css'));
        osc_enqueue_style('campus-teach', campus_asset('css/teach.css'));
    }
}

/**
 * The account nav: core draws it, Campus styles it. The argument is kept for the pages that pass it.
 *
 * @param string $current unused
 */
function campus_account_nav(string $current): string
{
    return osc_account_nav();
}

/**
 * Your orders in the account menu, lit on an order's page too. Core's entry is kept when it has one.
 *
 * @param mixed $options the `user_menu_filter` entries
 *
 * @return array<int,mixed>
 */
function campus_orders_entry($options): array
{
    $options = is_array($options) ? $options : [];
    foreach ($options as $k => $option) {
        if (is_array($option) && ($option['class'] ?? '') === 'opt_billing_orders') {
            $options[$k]['match'] = array_values(array_unique(array_merge((array) ($option['match'] ?? []), ['route:campus-order'])));

            return $options;
        }
    }
    if (function_exists('osc_billing_enabled') && osc_billing_enabled()) {
        $options[] = [
            'name' => __('Your orders', 'campus'), 'url' => (string) osc_billing_orders_url(), 'class' => 'opt_billing_orders',
            'order' => 30, 'icon' => 'receipt', 'match' => ['route:campus-order'],
        ];
    }

    return $options;
}
