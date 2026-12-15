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
const CAMPUS_TEACH_ROUTES = ['lms-teach', 'lms-teach-courses', 'lms-teach-course', 'lms-teach-outline', 'lms-teach-lesson', 'lms-teach-quiz', 'lms-teach-students', 'lms-teach-earnings'];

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

/** The account layout and the teacher sheet on the teacher pages, and the public teacher page's own sheet. */
function campus_enqueue_teach_styles(): void
{
    if (campus_route_is('lms-teacher-page')) {
        osc_enqueue_style('campus-teacher', campus_asset('css/teacher.css'));

        return;
    }
    if (campus_is_teach_route()) {
        osc_enqueue_style('campus-account', campus_asset('css/account.css'));
        osc_enqueue_style('campus-teach', campus_asset('css/teach.css'));
    }
}

/**
 * The user_menu_filter filter: Students takes the people icon and Earnings the receipt icon instead of the Teaching group's cap.
 *
 * @param mixed $items
 *
 * @return mixed
 */
function campus_teach_menu_icons($items)
{
    if (!is_array($items)) {
        return $items;
    }
    foreach ($items as $i => $item) {
        if (!is_array($item)) {
            continue;
        }
        $icon = ['opt_lms_teach_students' => 'user', 'opt_lms_teach_earnings' => 'receipt'][$item['class'] ?? ''] ?? '';
        if ($icon !== '') {
            $items[$i]['icon'] = $icon;
        }
    }

    return $items;
}
