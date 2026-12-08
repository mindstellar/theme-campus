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

// "What you will learn": the course's own points, as typed. Needs $campus_lms from item.php.
// osc_esc_html() keeps entities, so a point about an entity would lose it.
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
            <li><?php echo campus_icon('check', true); ?><span><?php echo htmlspecialchars($campus_point, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></span></li>
        <?php } ?>
    </ul>
</section>
