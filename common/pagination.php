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

/*
 * Numbered pages with real URLs. Expects $campus_state and $campus_pages (page count).
 */
if ($campus_pages > 1) {
    $campus_cur  = (int) $campus_state['page'];
    $campus_show = array_unique(array_filter([1, $campus_cur - 1, $campus_cur, $campus_cur + 1, $campus_pages], static fn ($p) => $p >= 1 && $p <= $campus_pages));
    sort($campus_show);
    $campus_last = 0;
    ?>
    <nav class="pages" aria-label="<?php echo osc_esc_html(__('Pages', 'campus')); ?>">
        <?php if ($campus_cur > 1) { ?>
            <a href="<?php echo osc_esc_html(campus_catalogue_url($campus_state, ['page' => $campus_cur - 1])); ?>" rel="prev"><?php _e('Previous', 'campus'); ?></a>
        <?php } ?>
        <?php foreach ($campus_show as $campus_p) { ?>
            <?php if ($campus_p - $campus_last > 1) { ?><span aria-hidden="true">…</span><?php } ?>
            <a<?php echo $campus_p === $campus_cur ? ' class="on" aria-current="page"' : ''; ?> href="<?php echo osc_esc_html(campus_catalogue_url($campus_state, ['page' => $campus_p])); ?>"><?php echo $campus_p; ?></a>
            <?php $campus_last = $campus_p; ?>
        <?php } ?>
        <?php if ($campus_cur < $campus_pages) { ?>
            <a href="<?php echo osc_esc_html(campus_catalogue_url($campus_state, ['page' => $campus_cur + 1])); ?>" rel="next"><?php _e('Next', 'campus'); ?></a>
        <?php } ?>
    </nav>
<?php }
