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
 * The empty shop: no course is published yet. Prints a note, two buttons, a ghost grid,
 * and a hint only a signed-in admin sees.
 */
$campus_admin   = osc_is_admin_user_logged_in();
$campus_courses = $campus_admin ? (string) osc_route_admin_url('lms-courses') : '';
?>
<div class="empty">
    <div>
        <h2><?php _e('Courses are on their way', 'campus'); ?></h2>
        <p><?php echo osc_esc_html(sprintf(__('%s has not published a course yet. Check back soon.', 'campus'), osc_page_title())); ?></p>
        <p class="empty-actions">
            <?php if (osc_users_enabled() && osc_user_registration_enabled() && !osc_is_web_user_logged_in()) { ?>
                <a class="btn" href="<?php echo osc_esc_html(osc_register_account_url()); ?>"><?php _e('Make an account', 'campus'); ?></a>
            <?php } ?>
            <a class="btn btn-secondary" href="<?php echo osc_esc_html(osc_contact_url()); ?>"><?php _e('Contact us', 'campus'); ?></a>
        </p>
        <?php if ($campus_admin) { ?>
            <?php if ($campus_courses !== '') { ?>
                <p class="admin-hint"><?php echo osc_esc_html(__('Only you see this, as the site admin: add a course. It shows here once its product is published.', 'campus')); ?> <a href="<?php echo osc_esc_html($campus_courses); ?>"><?php echo osc_esc_html(__('Plugins › LMS › Courses', 'campus')); ?></a></p>
            <?php } else { ?>
                <p class="admin-hint"><?php echo osc_esc_html(__('Only you see this, as the site admin: add a product in the admin to show a course here.', 'campus')); ?> <a href="<?php echo osc_esc_html(osc_admin_base_url(true)); ?>"><?php _e('Open the admin', 'campus'); ?></a></p>
            <?php } ?>
        <?php } ?>
    </div>
    <div class="ghost-grid" aria-hidden="true">
        <?php for ($campus_g = 0; $campus_g < 4; $campus_g++) { ?>
            <div class="ghost-card"><i></i><i></i><i></i></div>
        <?php } ?>
    </div>
</div>
