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

if (!defined('ABS_PATH')) {
    exit('Direct access is not allowed.');
}

require_once CAMPUS_DIR . '/common/catalogue.php';

osc_enqueue_style('campus-catalogue', campus_asset('css/catalogue.css'));
osc_enqueue_style('campus-home', campus_asset('css/home.css'));
// Core's block layout, for a text or an image and text section.
osc_enqueue_style('osc-page-blocks');

campus_page_data_set('page', 'home');

// Whether the shop has any product at all; a failed read is not "empty".
$campus_any   = campus_api('listings', ['limit' => 1, 'count' => 'true', 'fields' => 'id']);
$campus_empty = $campus_any !== null && (int) ($campus_any['meta']['total'] ?? 0) === 0;

// The LMS plugin prints the signed-in student's courses here; nothing for anyone else.
$campus_strip = '';
if (osc_is_web_user_logged_in()) {
    ob_start();
    osc_run_hook('lms_continue_learning');
    $campus_strip = trim((string) ob_get_clean());
}
campus_home_strip($campus_strip !== '');
$campus_who = $campus_strip !== '' ? (string) strtok(trim((string) osc_logged_user_name()), ' ') : '';
// My courses is the LMS plugin's route; the strip only prints while the plugin is on.
$campus_mine = $campus_strip !== '' ? (string) osc_route_url('lms-learn') : '';

// Sections run before the header, so the page data block in the head lists the first course grid.
ob_start();
foreach (campus_home_rows(true) as $campus_row) {
    $campus_type = (string) ($campus_row['s_type'] ?? '');
    // A shop with no course shows its hero and the empty panel only.
    if ($campus_empty && $campus_type !== 'campus.hero') {
        continue;
    }
    if (!campus_is_preview() || $campus_type !== 'core.rich_text') {
        osc_render_widget($campus_row);
        continue;
    }
    ob_start();
    osc_render_widget($campus_row);
    $campus_html = trim((string) ob_get_clean());
    if ($campus_html !== '') {
        echo '<div class="wrap"' . campus_sec_attrs($campus_row, __('Text block', 'campus')) . '>' . $campus_html . '</div>';
    }
}
$campus_sections = (string) ob_get_clean();

osc_current_web_theme_path('common/header.php');
?>
<?php if ($campus_strip !== '') { ?>
<section class="section-tight welcome-top">
    <div class="wrap">
        <div class="welcome">
            <div>
                <h1><?php echo osc_esc_html($campus_who !== '' ? sprintf(__('Welcome back, %s', 'campus'), $campus_who) : __('Welcome back', 'campus')); ?></h1>
                <p><?php _e('Pick up where you left off.', 'campus'); ?></p>
            </div>
            <?php if ($campus_mine !== '') { ?>
                <a class="more" href="<?php echo osc_esc_html($campus_mine); ?>"><?php _e('All my courses', 'campus'); ?><?php echo campus_icon('arrow', true); ?></a>
            <?php } ?>
        </div>
        <?php echo $campus_strip; ?>
    </div>
</section>
<?php } ?>
<?php echo $campus_sections; ?>
<?php if ($campus_empty) { ?>
    <section class="section"><div class="wrap"><?php campus_partial('empty.php', []); ?></div></section>
<?php } ?>
<?php echo campus_api_error(true); ?>
<?php osc_current_web_theme_path('common/footer.php'); ?>
