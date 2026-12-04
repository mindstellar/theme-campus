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

// "Your teacher": the course's teacher, with the photo, line and text of the home page's Teacher row when the name matches.
$campus_name = campus_course_teacher($campus_lms);
if ($campus_name === '') {
    return;
}
$campus_entry = campus_teacher($campus_name);
$campus_photo = (string) ($campus_entry['photo'] ?? '');
$campus_line  = trim((string) ($campus_entry['line'] ?? ''));
$campus_about = trim((string) ($campus_entry['about'] ?? ''));
?>
<section id="teacher">
    <h2><?php echo osc_esc_html(__('Your teacher', 'campus')); ?></h2>
    <div class="teacher-block<?php echo $campus_photo === '' ? ' no-photo' : ''; ?>">
        <?php if ($campus_photo !== '') { ?>
            <img src="<?php echo osc_esc_html($campus_photo); ?>" alt="" width="120" height="120" loading="lazy" decoding="async">
        <?php } ?>
        <div>
            <h3><?php echo osc_esc_html($campus_name); ?></h3>
            <?php if ($campus_line !== '') { ?>
                <p class="role"><?php echo osc_esc_html($campus_line); ?></p>
            <?php } ?>
            <?php if ($campus_about !== '') { ?>
                <p class="prose"><?php echo nl2br(osc_esc_html($campus_about), false); ?></p>
            <?php } ?>
        </div>
    </div>
</section>
