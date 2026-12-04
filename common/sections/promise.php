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

/** @var array<string,mixed> $config */
/** @var array<string,mixed> $row */
?>
<section class="section"<?php echo campus_sec_attrs($row, __('Promise row', 'campus')); ?>>
    <div class="wrap">
        <div class="promise">
            <div><h3><?php _e('Learn at your pace', 'campus'); ?></h3><p><?php _e('Short video lessons with notes. Stop any time and pick up where you left off, on your phone or your laptop.', 'campus'); ?></p></div>
            <div><h3><?php _e('Files to keep', 'campus'); ?></h3><p><?php _e('Practice sheets, templates and checklists come with the lessons that use them.', 'campus'); ?></p></div>
            <div><h3><?php _e('A certificate at the end', 'campus'); ?></h3><p><?php _e('Finish every lesson and pass the quizzes to get a certificate anyone can check online.', 'campus'); ?></p></div>
        </div>
    </div>
</section>
