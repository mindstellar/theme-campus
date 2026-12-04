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

// The words campus-core.js shows: search suggestions and the colour scheme button.
$campus_menu_i18n = [
    'products' => __('Courses', 'campus'),
    'seeAll'   => __('See all results for “%s”', 'campus'),
    'noMatch'  => __('No courses match “%s”. Try a shorter word.', 'campus'),
    'scheme'   => __('Colour scheme', 'campus'),
    'system'   => __('System', 'campus'),
    'light'    => __('Light', 'campus'),
    'dark'     => __('Dark', 'campus'),
];
?>
<script type="application/json" id="campus-i18n"><?php echo json_encode($campus_menu_i18n, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?></script>
