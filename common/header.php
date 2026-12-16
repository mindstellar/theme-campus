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

$campus_explore = campus_explore();
$campus_query   = osc_is_search_page() ? (string) osc_search_pattern() : '';
$campus_in      = osc_is_web_user_logged_in();
$campus_name    = $campus_in ? trim((string) osc_logged_user_name()) : '';
$campus_menu    = $campus_in ? osc_account_nav_items(null, false) : [];
$campus_note    = campus_text_setting('announcement');
?><!DOCTYPE html>
<html lang="<?php echo osc_esc_html(str_replace('_', '-', osc_current_user_locale())); ?>" dir="<?php echo osc_locale_text_direction() === 'rtl' ? 'rtl' : 'ltr'; ?>" data-theme="<?php echo osc_esc_html(campus_scheme()); ?>"<?php echo campus_html_attrs(); ?>>
<head>
<?php osc_current_web_theme_path('common/head.php'); ?>
</head>
<body<?php echo campus_is_full_width() ? ' class="layout-full-width"' : ''; ?>>
<?php osc_current_web_theme_path('common/icons.php'); ?>
<a class="skip" href="#main"><?php _e('Skip to content', 'campus'); ?></a>
<div class="app">
<?php if ($campus_note !== '') { ?>
    <div class="announce"><div class="wrap"><?php echo osc_esc_html($campus_note); ?></div></div>
<?php } ?>
<header class="site-header" id="hdr">
    <div class="wrap">
        <?php echo campus_logo(); ?>
        <?php if ($campus_explore !== []) { ?>
            <div class="explore">
                <button class="nav-explore" type="button" data-explore-toggle aria-expanded="false" aria-controls="campus-explore"><?php _e('Explore', 'campus'); ?> <?php echo campus_icon('down', true); ?></button>
                <nav class="explore-panel" id="campus-explore" data-explore hidden aria-label="<?php echo osc_esc_html(__('Topics', 'campus')); ?>">
                    <?php foreach ($campus_explore as $campus_item) { ?>
                        <a href="<?php echo osc_esc_html((string) $campus_item['url']); ?>"<?php echo campus_menu_current((string) $campus_item['url']) ? ' aria-current="page"' : ''; ?>><?php echo osc_esc_html((string) $campus_item['label']); ?></a>
                    <?php } ?>
                </nav>
            </div>
        <?php } ?>
        <form class="header-search nocsrf" id="campus-search" role="search" action="<?php echo osc_esc_html(osc_base_url(true)); ?>" method="get" data-search>
            <?php echo campus_language_field(); ?>
            <input type="hidden" name="page" value="search">
            <?php echo campus_icon('search'); ?>
            <label class="visually-hidden" for="campus-q"><?php _e('Search courses', 'campus'); ?></label>
            <input id="campus-q" type="search" name="sPattern" value="<?php echo osc_esc_html($campus_query); ?>" placeholder="<?php echo osc_esc_html(__('Search courses', 'campus')); ?>" autocomplete="off" data-search-input>
            <div class="suggest" data-suggest hidden></div>
        </form>
        <nav class="header-actions" aria-label="<?php echo osc_esc_html(__('Account', 'campus')); ?>">
            <a class="icon-btn header-menu-btn" href="#campus-search" aria-controls="campus-search" aria-expanded="false" data-search-toggle aria-label="<?php echo osc_esc_html(__('Search courses', 'campus')); ?>"><?php echo campus_icon('search'); ?></a>
            <button class="icon-btn hide-sm" type="button" data-scheme-toggle aria-pressed="false" aria-label="<?php echo osc_esc_html(__('Colour scheme', 'campus')); ?>"><?php echo campus_icon('contrast'); ?></button>
            <button class="icon-btn" type="button" data-cart-open aria-haspopup="dialog" aria-label="<?php echo osc_esc_html(__('Cart', 'campus')); ?>"><?php echo campus_icon('bag'); ?><span class="count num" data-cart-count hidden>0</span></button>
            <?php if (osc_users_enabled()) { ?>
                <?php if ($campus_in) { ?>
                    <details class="acct-menu" data-acct>
                        <summary class="avatar-btn" aria-label="<?php echo osc_esc_html(__('Your account', 'campus')); ?>"><span class="avatar" aria-hidden="true"><?php echo osc_esc_html($campus_name !== '' ? mb_strtoupper(mb_substr($campus_name, 0, 1, 'UTF-8'), 'UTF-8') : '?'); ?></span></summary>
                        <div class="acct-panel">
                            <?php if ($campus_name !== '') { ?>
                                <p class="acct-name"><?php echo osc_esc_html($campus_name); ?></p>
                            <?php } ?>
                            <?php foreach ($campus_menu as $campus_item) { ?>
                                <a href="<?php echo osc_esc_html((string) ($campus_item['url'] ?? '')); ?>"><?php echo osc_esc_html((string) ($campus_item['name'] ?? '')); ?></a>
                            <?php } ?>
                        </div>
                    </details>
                <?php } else { ?>
                    <a class="<?php echo osc_user_registration_enabled() ? 'header-link hide-sm' : 'btn btn-secondary btn-sm'; ?>" href="<?php echo osc_esc_html(osc_user_login_url()); ?>"><?php _e('Log in', 'campus'); ?></a>
                    <?php if (osc_user_registration_enabled()) { ?>
                        <a class="btn btn-secondary btn-sm" href="<?php echo osc_esc_html(osc_register_account_url()); ?>"><?php _e('Sign up', 'campus'); ?></a>
                    <?php } ?>
                <?php } ?>
            <?php } ?>
        </nav>
    </div>
</header>
<?php
osc_current_web_theme_path('common/menu.php');
ob_start();
osc_show_flash_message();
$campus_flash = trim((string) ob_get_clean());
if ($campus_flash !== '') {
    echo '<div class="wrap">' . $campus_flash . '</div>';
}
?>
<main id="main">
