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

$campus_file = (string) __get('file');
$campus_page = static function () use ($campus_file): void {
    if (preg_match('/^(?:cart\/)?[a-z0-9-]+\.php$/', $campus_file) === 1 && is_file(CAMPUS_DIR . '/' . $campus_file)) {
        require CAMPUS_DIR . '/' . $campus_file;
    } else {
        osc_render_file();
    }
};

$campus_focus = campus_route_is('lms-learn-lesson') ? 'learn-body' : (campus_route_is('lms-learn-certificate') ? 'cert-body' : '');
if ($campus_focus !== '') {
    // The lesson and the certificate are focus layouts: no site header or footer.
    ?><!DOCTYPE html>
<html lang="<?php echo osc_esc_html(str_replace('_', '-', osc_current_user_locale())); ?>" dir="<?php echo osc_locale_text_direction() === 'rtl' ? 'rtl' : 'ltr'; ?>" data-theme="<?php echo osc_esc_html(campus_scheme()); ?>"<?php echo campus_html_attrs(); ?>>
<head>
<?php osc_current_web_theme_path('common/head.php'); ?>
</head>
<body class="<?php echo $campus_focus; ?>">
<?php osc_current_web_theme_path('common/icons.php'); ?>
<a class="skip" href="#main"><?php _e('Skip to content', 'campus'); ?></a>
<main id="main">
<?php $campus_page(); ?>
</main>
<?php osc_run_hook('footer'); ?>
</body>
</html>
<?php
    return;
}

if (campus_route_is('lms-learn')) {
    // My courses is an account page: the plugin's list sits beside the account menu.
    osc_current_web_theme_path('common/header.php');
    ?>
<div class="wrap">
    <div class="acct">
        <?php echo osc_account_nav(); ?>
        <div class="acct-main">
            <h1><?php _e('My courses', 'campus'); ?></h1>
            <?php $campus_page(); ?>
        </div>
    </div>
</div>
<?php
    osc_current_web_theme_path('common/footer.php');

    return;
}

if (campus_route_is('lms-teacher-page')) {
    // A teacher's public page: the plugin's markup between the header and the footer; teacher.css makes its head a band.
    osc_current_web_theme_path('common/header.php');
    echo '<div class="wrap">';
    $campus_page();
    echo '</div>';
    osc_current_web_theme_path('common/footer.php');

    return;
}

// Pages that themes and plugins add with osc_add_route(): the routed file inside the shop header and footer.
osc_current_web_theme_path('common/header.php');
$campus_page();
osc_current_web_theme_path('common/footer.php');
