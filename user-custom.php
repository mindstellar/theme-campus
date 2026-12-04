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

// Account pages that plugins add. My courses gets Campus's account layout from custom.php; the rest mirror core's fallback for this file.
if (campus_route_is('lms-learn')) {
    require CAMPUS_DIR . '/custom.php';

    return;
}

$campus_heading = (string) osc_gui_custom_heading();
osc_gui_view('', ABS_PATH . 'oc-includes/osclass/gui/account/user-custom-content.php', [
    'heading' => $campus_heading,
    'title'   => trim($campus_heading . ' — ' . osc_page_title(), ' —'),
]);
