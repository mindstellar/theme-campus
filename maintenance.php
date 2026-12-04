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

$campus_site   = (string) osc_page_title();
$campus_note   = function_exists('osc_sanitize_maintenance_message') ? osc_sanitize_maintenance_message(osc_get_preference('maintenance_message')) : '';
$campus_scheme = function_exists('campus_scheme') ? campus_scheme() : '';
$campus_files  = ['fonts/hanken-grotesk-latin.woff2', 'fonts/bricolage-grotesque-latin.woff2'];
?><!DOCTYPE html>
<html lang="<?php echo osc_esc_html(str_replace('_', '-', osc_current_user_locale())); ?>"<?php echo $campus_scheme !== '' ? ' data-theme="' . osc_esc_html($campus_scheme) . '"' : ''; ?>>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?php echo osc_esc_html($campus_site . ' - ' . __('back soon', 'campus')); ?></title>
<?php foreach ($campus_files as $campus_file) { ?>
    <link rel="preload" href="<?php echo osc_esc_html(osc_current_web_theme_url($campus_file)); ?>" as="font" type="font/woff2" crossorigin>
<?php } ?>
    <link rel="stylesheet" href="<?php echo osc_esc_html(osc_current_web_theme_url('css/tokens.css')); ?>">
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; text-align: center; padding: 32px; background: var(--bg); color: var(--ink); font: 400 17px/1.6 var(--font-body); }
        main { max-width: 520px; display: grid; gap: 12px; justify-items: center; }
        .mark { width: 40px; height: 40px; border-radius: 12px; background: var(--brand); display: grid; place-items: center; color: var(--on-brand); font: 800 22px var(--font-display); }
        h1 { margin: 0; font: 800 clamp(28px, 6vw, 44px)/1.1 var(--font-display); letter-spacing: -0.03em; }
        p { margin: 0; color: var(--ink-muted); }
    </style>
    <script>
        (function () { try { var v = localStorage.getItem('campus-scheme'); if (v === 'light' || v === 'dark') { document.documentElement.setAttribute('data-theme', v); } else if (v === 'system') { document.documentElement.removeAttribute('data-theme'); } } catch (e) {} })();
    </script>
</head>
<body>
<main>
    <span class="mark" aria-hidden="true"><?php echo osc_esc_html($campus_site !== '' ? mb_strtoupper(mb_substr($campus_site, 0, 1, 'UTF-8'), 'UTF-8') : 'C'); ?></span>
    <h1><?php _e('We will be back soon', 'campus'); ?></h1>
    <p><?php echo $campus_note !== '' ? nl2br(osc_esc_html($campus_note), false) : osc_esc_html(__('The site is being updated. Please check again in a few minutes.', 'campus')); ?></p>
    <p><?php echo osc_esc_html($campus_site); ?></p>
</main>
</body>
</html>
