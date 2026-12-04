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

$campus_listings = campus_featured_listings((string) ($config['source'] ?? 'premium'), (string) ($config['ids'] ?? ''), campus_clamp($config['count'] ?? 4, 4, 8, 4));
if ($campus_listings === []) {
    echo campus_api_error(true);
    if (!campus_is_preview()) {
        return;
    }
}
campus_home_track($campus_listings);

$campus_title_default = __('Featured courses', 'campus');
$campus_title         = trim((string) ($config['title'] ?? ''));
$campus_text          = trim((string) ($config['text'] ?? ''));
?>
<section class="section-tight"<?php echo campus_sec_attrs($row, __('Featured courses', 'campus')); ?>>
    <div class="wrap">
        <div class="section-head">
            <div><h2<?php echo campus_field_attr('title', $campus_title_default); ?>><?php echo osc_esc_html($campus_title !== '' ? $campus_title : $campus_title_default); ?></h2><?php if ($campus_text !== '') { ?><p<?php echo campus_field_attr('text'); ?>><?php echo osc_esc_html($campus_text); ?></p><?php } ?></div>
        </div>
        <?php if ($campus_listings === []) { ?>
            <p class="empty-line"><?php echo osc_esc_html(__('No course to show yet. Check the product numbers, or choose another source.', 'campus')); ?></p>
        <?php } else { ?>
            <div class="grid">
                <?php foreach ($campus_listings as $campus_l) {
                    // Lazy, so the hero photo above is not kept waiting by them.
                    echo campus_card($campus_l);
                } ?>
            </div>
        <?php } ?>
    </div>
</section>
