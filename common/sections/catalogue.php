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

require_once CAMPUS_DIR . '/common/catalogue.php';

$campus_body     = campus_api('listings', ['sort' => 'created', 'order' => 'desc', 'limit' => campus_clamp($config['count'] ?? 12, 4, 12, 12), 'count' => 'true', 'include' => 'rating', 'fields' => CAMPUS_CARD_FIELDS]);
$campus_listings = is_array($campus_body['data'] ?? null) ? array_values(array_filter($campus_body['data'], 'is_array')) : [];
if ($campus_listings === []) {
    echo campus_api_error(true);

    return;
}
campus_home_track($campus_listings);

$campus_all    = (string) osc_search_url();
$campus_total  = max(count($campus_listings), (int) ($campus_body['meta']['total'] ?? 0));
$campus_chips  = campus_home_chips();
$campus_topics = count($campus_chips);
$campus_line   = sprintf(_n('%d course', '%d courses', $campus_total, 'campus'), $campus_total);
if ($campus_topics > 0) {
    /* translators: 1: "12 courses", 2: "6 topics" */
    $campus_line = sprintf(__('%1$s in %2$s.', 'campus'), $campus_line, sprintf(_n('%d topic', '%d topics', $campus_topics, 'campus'), $campus_topics));
    array_unshift($campus_chips, [__('All', 'campus'), $campus_all, $campus_total, true]);
}

$campus_title_default = __('Browse all courses', 'campus');
$campus_title         = trim((string) ($config['title'] ?? ''));
?>
<section class="section"<?php echo campus_sec_attrs($row, __('All courses', 'campus')); ?>>
    <div class="wrap">
        <div class="section-head">
            <div><h2<?php echo campus_field_attr('title', $campus_title_default); ?>><?php echo osc_esc_html($campus_title !== '' ? $campus_title : $campus_title_default); ?></h2><p><?php echo osc_esc_html($campus_line); ?></p></div>
            <a class="more" href="<?php echo osc_esc_html($campus_all); ?>"><?php _e('See all courses', 'campus'); ?></a>
        </div>
        <?php campus_partial('chips.php', ['campus_chips' => $campus_chips, 'campus_chips_label' => __('Browse by topic', 'campus')]); ?>
        <div class="grid">
            <?php foreach ($campus_listings as $campus_i => $campus_l) {
                echo campus_card($campus_l, ['eager' => $campus_i < 4]);
            } ?>
        </div>
    </div>
</section>
