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

$campus_teachers = campus_teacher_entries($config);
if ($campus_teachers === [] && !campus_is_preview()) {
    return;
}
$campus_title_default = __('Meet your teachers', 'campus');
$campus_title         = trim((string) ($config['title'] ?? ''));
$campus_text          = trim((string) ($config['text'] ?? ''));
?>
<section class="section section-alt" id="teachers"<?php echo campus_sec_attrs($row, __('Teacher row', 'campus')); ?>>
    <div class="wrap">
        <div class="section-head">
            <div><h2<?php echo campus_field_attr('title', $campus_title_default); ?>><?php echo osc_esc_html($campus_title !== '' ? $campus_title : $campus_title_default); ?></h2><?php if ($campus_text !== '') { ?><p<?php echo campus_field_attr('text'); ?>><?php echo osc_esc_html($campus_text); ?></p><?php } ?></div>
        </div>
        <?php if ($campus_teachers === []) { ?>
            <p class="empty-line"><?php echo osc_esc_html(__('Add a name to a teacher to show this row.', 'campus')); ?></p>
        <?php } else { ?>
            <div class="teachers">
                <?php foreach ($campus_teachers as $campus_t) { ?>
                    <div class="teacher">
                        <?php if ($campus_t['photo'] !== '') { ?>
                            <img src="<?php echo osc_esc_html($campus_t['photo']); ?>" alt="" width="132" height="132" loading="lazy" decoding="async">
                        <?php } else { ?>
                            <span class="teacher-ph" aria-hidden="true"><?php echo osc_esc_html(mb_strtoupper(mb_substr($campus_t['name'], 0, 1, 'UTF-8'), 'UTF-8')); ?></span>
                        <?php } ?>
                        <b<?php echo campus_field_attr($campus_t['n'] . '_name'); ?>><?php echo osc_esc_html($campus_t['name']); ?></b>
                        <?php if ($campus_t['line'] !== '') { ?><span<?php echo campus_field_attr($campus_t['n'] . '_line'); ?>><?php echo osc_esc_html($campus_t['line']); ?></span><?php } ?>
                    </div>
                <?php } ?>
            </div>
        <?php } ?>
    </div>
</section>
