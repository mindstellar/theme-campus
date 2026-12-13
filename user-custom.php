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

// Account pages that plugins add. My courses gets Campus's account layout from custom.php; the rest mirror core's fallback for this file.
if (campus_route_is('lms-learn')) {
    require CAMPUS_DIR . '/custom.php';

    return;
}

// Teaching pages draw their own heading, so the layout adds only the header, the account menu and the footer.
if (campus_is_teach_route()) {
    osc_current_web_theme_path('common/header.php');
    ?>
<div class="wrap">
    <div class="acct">
        <?php echo campus_account_nav(''); ?>
        <div class="acct-main">
            <?php osc_render_file(); ?>
        </div>
    </div>
</div>
<?php
    osc_current_web_theme_path('common/footer.php');

    return;
}

$campus_heading = (string) osc_gui_custom_heading();
osc_gui_view('', ABS_PATH . 'oc-includes/osclass/gui/account/user-custom-content.php', [
    'heading' => $campus_heading,
    'title'   => trim($campus_heading . ' — ' . osc_page_title(), ' —'),
]);
