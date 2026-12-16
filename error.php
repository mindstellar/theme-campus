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

$campus_error = View::getInstance()->_get('error');
if (!is_string($campus_error) || $campus_error === '') {
    $campus_error = __('Something went wrong. Please try again in a moment.', 'campus');
}
osc_current_web_theme_path('common/header.php');
?>
<div class="wrap">
    <section class="error-page">
        <h1><?php _e('Something went wrong', 'campus'); ?></h1>
        <p><?php echo osc_esc_html($campus_error); ?></p>
        <a class="btn" href="<?php echo osc_esc_html(campus_home_url()); ?>"><?php _e('Back to all courses', 'campus'); ?></a>
    </section>
</div>
<?php osc_current_web_theme_path('common/footer.php'); ?>
