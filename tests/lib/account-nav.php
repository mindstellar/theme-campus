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
 * A small stand-in for core's osc_account_nav(): the menu entries in `$GLOBALS['nav_items']`
 * drawn in core's markup, grouped, with the entry whose `match` names the current route lit.
 */

if (!function_exists('osc_account_nav')) {
    function osc_account_nav(): string
    {
        $groups = [];
        foreach ($GLOBALS['nav_items'] as $item) {
            $groups[(string) ($item['group'] ?? '')][] = $item;
        }
        $html = '<nav class="oe-account-nav"><details class="oe-account-nav-menu" open>';
        foreach ($groups as $key => $items) {
            $html .= '<ul class="oe-account-nav-list" data-group="' . $key . '">';
            foreach ($items as $item) {
                $on    = in_array('route:' . $GLOBALS['route'], (array) ($item['match'] ?? []), true);
                $html .= '<li class="' . $item['class'] . '"><a href="' . $item['url'] . '"' . ($on ? ' aria-current="page"' : '') . '><span>' . $item['name'] . '</span></a></li>';
            }
            $html .= '</ul>';
        }

        return $html . '</details></nav>';
    }
}
