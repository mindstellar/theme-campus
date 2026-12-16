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

$campus_pid  = (int) osc_static_page_id();
$campus_body = $campus_pid > 0 ? campus_api('pages/' . $campus_pid) : null;
$campus_page = is_array($campus_body['data'] ?? null) ? $campus_body['data'] : null;

if ($campus_page === null) {
    http_response_code(404);
    osc_current_web_theme_path('404.php');

    return;
}

$campus_tokens = ['{WEB_URL}', '{WEB_TITLE}'];
$campus_values = [osc_base_url(), osc_page_title()];
$campus_page['title'] = str_ireplace($campus_tokens, $campus_values, (string) $campus_page['title']);
$campus_page['text']  = str_ireplace($campus_tokens, $campus_values, (string) $campus_page['text']);

osc_enqueue_style('campus-page', campus_asset('css/page.css'));
osc_current_web_theme_path('common/header.php');
?>
<div class="wrap">
    <article class="page">
        <nav class="crumbs" aria-label="<?php echo osc_esc_html(__('Breadcrumb', 'campus')); ?>">
            <a href="<?php echo osc_esc_html(campus_home_url()); ?>"><?php _e('Home', 'campus'); ?></a>
            <span aria-hidden="true">/</span>
            <span aria-current="page"><?php echo osc_esc_html((string) $campus_page['title']); ?></span>
        </nav>
        <h1<?php echo function_exists('osc_static_page_title_hidden') && osc_static_page_title_hidden() ? ' class="oe-sr-only"' : ''; ?>><?php echo osc_esc_html((string) $campus_page['title']); ?></h1>
        <div class="page-body">
            <?php echo (string) $campus_page['text']; ?>
        </div>
    </article>
</div>
<?php osc_current_web_theme_path('common/footer.php'); ?>
