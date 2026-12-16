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

$campus_down = campus_api_failed();
if ($campus_down && !headers_sent()) {
    http_response_code(503);
}
osc_current_web_theme_path('common/header.php');
$campus_cats = array_slice(campus_explore(), 0, 7);
?>
<div class="wrap">
    <section class="error-page">
        <?php if ($campus_down) { ?>
            <h1><?php _e('This page is not loading right now.', 'campus'); ?></h1>
            <p><?php _e('The site is slow to answer. Nothing is lost and your cart is safe. Try again in a moment.', 'campus'); ?></p>
            <div class="actions">
                <a class="btn" href=""><?php _e('Try again', 'campus'); ?></a>
                <a class="btn btn-secondary" href="<?php echo osc_esc_html(campus_home_url()); ?>"><?php _e('Back to all courses', 'campus'); ?></a>
            </div>
        <?php } else { ?>
            <span class="code num" aria-hidden="true">404</span>
            <h1><?php _e('This page could not be found.', 'campus'); ?></h1>
            <p><?php _e('The course may have moved, or the link may be mistyped. Try a search or pick a topic.', 'campus'); ?></p>
            <div class="actions">
                <a class="btn" href="<?php echo osc_esc_html(campus_home_url()); ?>"><?php _e('Back to all courses', 'campus'); ?></a>
                <a class="btn btn-secondary" href="<?php echo osc_esc_html(osc_contact_url()); ?>"><?php _e('Contact us', 'campus'); ?></a>
            </div>
        <?php } ?>
        <?php if (!$campus_down && $campus_cats !== []) { ?>
            <div class="chips">
                <?php foreach ($campus_cats as $campus_cat) { ?>
                    <a class="chip" href="<?php echo osc_esc_html((string) $campus_cat['url']); ?>"><?php echo osc_esc_html((string) $campus_cat['label']); ?></a>
                <?php } ?>
            </div>
        <?php } ?>
    </section>
</div>
<?php osc_current_web_theme_path('common/footer.php'); ?>
