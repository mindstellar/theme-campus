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
 * The account nav on the theme's own account pages: core's list, drawn in Campus's markup.
 *
 * @param string $current `orders`, `wishlist` or `courses`, for pages core cannot recognise
 */
function campus_account_nav(string $current): string
{
    $items = osc_account_nav_items();
    $here  = ['orders' => 'opt_billing_orders', 'wishlist' => 'opt_wishlist', 'courses' => 'opt_lms'][$current] ?? '';
    $icons = [
        'opt_dashboard' => 'home', 'opt_items' => 'box', 'opt_alerts' => 'bell', 'opt_publicprofile' => 'eye', 'opt_account' => 'user',
        'opt_signin' => 'lock', 'opt_billing_orders' => 'receipt', 'opt_wishlist' => 'heart', 'opt_lms' => 'cap', 'opt_logout' => 'logout',
    ];
    $html  = '<nav class="acct-nav" aria-label="' . osc_esc_html(__('Account', 'campus')) . '">';
    foreach ($items as $item) {
        if (empty($item['name']) || empty($item['url'])) {
            continue;
        }
        $on    = !empty($item['current']) || ($here !== '' && ($item['class'] ?? '') === $here);
        $html .= '<a' . ($on ? ' class="on" aria-current="page"' : '') . ' href="' . osc_esc_html((string) $item['url']) . '">' . campus_icon($icons[$item['class'] ?? ''] ?? 'gear', true) . osc_esc_html((string) $item['name']) . '</a>';
    }

    return $html . '</nav>';
}
