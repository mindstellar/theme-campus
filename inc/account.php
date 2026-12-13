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

/** The LMS teacher pages and the nav entry each one belongs to. */
const CAMPUS_TEACH_ROUTES = [
    'lms-teach'         => 'opt_lms_teach',
    'lms-teach-courses' => 'opt_lms_teach_courses',
    'lms-teach-course'  => 'opt_lms_teach_courses',
    'lms-teach-outline' => 'opt_lms_teach_courses',
];

/** True on one of the LMS teacher pages. */
function campus_is_teach_route(): bool
{
    foreach (array_keys(CAMPUS_TEACH_ROUTES) as $route) {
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
 * The account nav on the theme's own account pages: core's list, drawn in Campus's markup.
 * A teacher's Teaching entries sit under their own heading, above Log out.
 *
 * @param string $current `orders`, `wishlist` or `courses`, for pages core cannot recognise
 */
function campus_account_nav(string $current): string
{
    $items = osc_account_nav_items();
    $here  = ['orders' => 'opt_billing_orders', 'wishlist' => 'opt_wishlist', 'courses' => 'opt_lms'][$current] ?? '';
    foreach (CAMPUS_TEACH_ROUTES as $route => $class) {
        if (campus_route_is($route)) {
            $here = $class;
        }
    }
    $icons = [
        'opt_dashboard' => 'home', 'opt_items' => 'box', 'opt_alerts' => 'bell', 'opt_publicprofile' => 'eye', 'opt_account' => 'user',
        'opt_signin' => 'lock', 'opt_billing_orders' => 'receipt', 'opt_wishlist' => 'heart', 'opt_lms' => 'cap', 'opt_logout' => 'logout',
        'opt_lms_teach' => 'home', 'opt_lms_teach_courses' => 'box',
    ];
    $link = static function (array $item) use ($here, $icons): string {
        $on = !empty($item['current']) || ($here !== '' && ($item['class'] ?? '') === $here);

        return '<a' . ($on ? ' class="on" aria-current="page"' : '') . ' href="' . osc_esc_html((string) $item['url']) . '">' . campus_icon($icons[$item['class'] ?? ''] ?? 'gear', true) . osc_esc_html((string) $item['name']) . '</a>';
    };
    $main = $teach = $last = [];
    foreach ($items as $item) {
        if (empty($item['name']) || empty($item['url'])) {
            continue;
        }
        $class = (string) ($item['class'] ?? '');
        if (str_starts_with($class, 'opt_lms_teach')) {
            $teach[] = $item;
        } elseif ($class === 'opt_logout') {
            $last[] = $item;
        } else {
            $main[] = $item;
        }
    }
    $html = '<nav class="acct-nav" aria-label="' . osc_esc_html(__('Account', 'campus')) . '">';
    foreach ($main as $item) {
        $html .= $link($item);
    }
    if ($teach !== []) {
        $html .= '<p class="acct-nav-group">' . osc_esc_html(__('Teaching', 'campus')) . '</p>';
        foreach ($teach as $item) {
            $html .= $link($item);
        }
    }
    foreach ($last as $item) {
        $html .= $link($item);
    }

    return $html . '</nav>';
}
