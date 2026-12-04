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

global $campus_lms;

// "What you will learn": the course's own points, plain text. Needs $campus_lms from item.php.
$campus_points = [];
foreach (is_array($campus_lms['learn'] ?? null) ? $campus_lms['learn'] : [] as $campus_point) {
    if (is_string($campus_point) && trim($campus_point) !== '') {
        $campus_points[] = trim($campus_point);
    }
}
if ($campus_points === []) {
    return;
}
?>
<section class="learn-box">
    <h2><?php echo osc_esc_html(__('What you will learn', 'campus')); ?></h2>
    <ul>
        <?php foreach ($campus_points as $campus_point) { ?>
            <li><?php echo campus_icon('check', true); ?><span><?php echo osc_esc_html($campus_point); ?></span></li>
        <?php } ?>
    </ul>
</section>
