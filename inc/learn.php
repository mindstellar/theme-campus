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
 * Styles for the LMS pages: the lesson shell, the account look for the course and My courses pages,
 * and the certificate sheet for the certificate and its check view.
 */
function campus_enqueue_learn(): void
{
    if (campus_route_is('lms-learn-lesson')) {
        osc_enqueue_style('campus-learn', campus_asset('css/learn.css'));
    } elseif (campus_route_is('lms-learn') || campus_route_is('lms-learn-course')) {
        osc_enqueue_style('campus-account', campus_asset('css/account.css'));
    } elseif (campus_route_is('lms-learn-certificate') || campus_route_is('lms-learn-check')) {
        osc_enqueue_style('campus-certificate', campus_asset('css/certificate.css'));
    }
}
osc_add_hook('header', 'campus_enqueue_learn', 6);

/**
 * The Campus logo on the lesson top bar, linking home.
 */
function campus_lesson_logo(): void
{
    echo campus_logo();
}
osc_add_hook('lms_lesson_top', 'campus_lesson_logo');
