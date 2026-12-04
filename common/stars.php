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

if (!function_exists('campus_stars_row')) {
    /**
     * Five star icons lit to the nearest half of $rating, as one labelled image.
     */
    function campus_stars_row(float $rating, string $value): string
    {
        $halves = (int) round(max(0.0, min(5.0, $rating)) * 2);
        $star   = static fn (string $class): string => '<svg class="ico sm' . $class . '" aria-hidden="true"><use href="#i-star"/></svg>';
        $out    = '<span class="stars" role="img" aria-label="' . osc_esc_html(sprintf(__('Rated %s out of 5', 'campus'), $value)) . '">';
        for ($i = 1; $i <= 5; $i++) {
            // A half star is a lit star cut in two over an unlit one.
            $out .= $halves === $i * 2 - 1 ? '<span class="half">' . $star('') . $star(' on') . '</span>' : $star($halves >= $i * 2 ? ' on' : '');
        }

        return $out . '</span>';
    }
}

if (!function_exists('campus_stars')) {
    /**
     * The average, five stars lit to its nearest half, and the count, or '' when there is no average.
     * The word "ratings" has its own span so a phone can hide it.
     */
    function campus_stars(?float $average, ?int $count = null): string
    {
        if ($average === null || $average <= 0) {
            return '';
        }
        $shown = number_format(min(5.0, $average), 1, '.', '');
        $out   = '<b class="num">' . osc_esc_html($shown) . '</b>' . campus_stars_row($average, $shown);
        if ($count !== null && $count > 0) {
            $out .= '<span class="n num">(' . $count . '<span class="rl"> ' . osc_esc_html(_n('rating', 'ratings', $count, 'campus')) . '</span>)</span>';
        }

        return $out;
    }
}
