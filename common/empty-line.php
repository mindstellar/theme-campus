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

/** @var array{slug:string,q:string,price:string,sort:string,page:int} $campus_state */
/** @var array<string,mixed>|null $campus_cat */

// The quiet line under an empty grid: a price filter, a search with no match, or a topic with no course yet.
$campus_topic = is_array($campus_cat) && $campus_state['q'] === '' ? trim((string) ($campus_cat['name'] ?? '')) : '';
?>
<p class="empty-line">
    <?php if ($campus_state['price'] !== '') { ?>
        <?php echo osc_esc_html(__('No courses match.', 'campus')); ?>
        <a href="<?php echo osc_esc_html(campus_catalogue_url($campus_state, ['price' => ''])); ?>"><?php echo osc_esc_html(__('Clear the price filter', 'campus')); ?></a>
    <?php } elseif ($campus_topic !== '') { ?>
        <?php echo osc_esc_html(sprintf(/* translators: %s: a topic name */ __('No courses in %s yet.', 'campus'), $campus_topic)); ?>
        <a href="<?php echo osc_esc_html(osc_search_url()); ?>"><?php echo osc_esc_html(__('See all courses', 'campus')); ?></a>
    <?php } else { ?>
        <?php echo osc_esc_html(__('No courses match.', 'campus')); ?>
        <a href="<?php echo osc_esc_html(osc_search_url()); ?>"><?php echo osc_esc_html(__('See all courses', 'campus')); ?></a>
    <?php } ?>
</p>
