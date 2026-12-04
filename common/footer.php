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

$campus_site  = (string) osc_page_title();
$campus_learn = array_slice(campus_explore(), 0, 6);
$campus_help  = campus_menu('footer');
$campus_note  = campus_text_setting('footer_note');
?>
</main>
<footer class="site-footer" id="foot">
    <div class="wrap">
        <div class="footer-grid">
            <div>
                <?php echo campus_logo(); ?>
                <?php if ($campus_note !== '') { ?>
                    <p><?php echo osc_esc_html($campus_note); ?></p>
                <?php } ?>
            </div>
            <div>
                <h4><?php _e('Learn', 'campus'); ?></h4>
                <ul>
                    <li><a href="<?php echo osc_esc_html(osc_search_url()); ?>"><?php _e('All courses', 'campus'); ?></a></li>
                    <?php foreach ($campus_learn as $campus_item) { ?>
                        <li><a href="<?php echo osc_esc_html((string) $campus_item['url']); ?>"><?php echo osc_esc_html((string) $campus_item['label']); ?></a></li>
                    <?php } ?>
                </ul>
            </div>
            <?php if (osc_users_enabled()) { ?>
                <div>
                    <h4><?php _e('Your account', 'campus'); ?></h4>
                    <ul>
                        <li><a href="<?php echo osc_esc_html(osc_is_web_user_logged_in() ? osc_user_dashboard_url() : osc_user_login_url()); ?>"><?php echo osc_is_web_user_logged_in() ? osc_esc_html(__('Account', 'campus')) : osc_esc_html(__('Log in', 'campus')); ?></a></li>
                        <?php if (function_exists('osc_billing_enabled') && osc_billing_enabled()) { ?>
                            <li><a href="<?php echo osc_esc_html((string) osc_billing_orders_url()); ?>"><?php _e('Your orders', 'campus'); ?></a></li>
                        <?php } ?>
                    </ul>
                </div>
            <?php } ?>
            <div>
                <h4><?php _e('Help', 'campus'); ?></h4>
                <ul>
                    <?php foreach ($campus_help as $campus_item) { ?>
                        <li><a href="<?php echo osc_esc_html((string) $campus_item['url']); ?>"><?php echo osc_esc_html((string) $campus_item['label']); ?></a></li>
                    <?php } ?>
                    <li><a href="<?php echo osc_esc_html(osc_contact_url()); ?>"><?php _e('Contact us', 'campus'); ?></a></li>
                </ul>
            </div>
        </div>
        <?php campus_widget_zone('footer', 'footer-widgets'); ?>
        <div class="footer-base">
            <span><?php echo osc_esc_html('© ' . date('Y') . ' ' . $campus_site); ?></span>
            <?php if (osc_count_web_enabled_locales() > 1) {
                $campus_current = osc_current_user_locale();
                osc_goto_first_locale(); ?>
                <nav class="footer-lang" aria-label="<?php echo osc_esc_html(__('Language', 'campus')); ?>">
                    <?php while (osc_has_web_enabled_locales()) { ?>
                        <a href="<?php echo osc_esc_html(osc_change_language_url(osc_locale_code())); ?>" lang="<?php echo osc_esc_html(str_replace('_', '-', osc_locale_code())); ?>"<?php echo osc_locale_code() === $campus_current ? ' class="on" aria-current="true"' : ''; ?>><?php echo osc_esc_html(osc_locale_name()); ?></a>
                    <?php } ?>
                </nav>
            <?php } ?>
            <button class="link-btn footer-scheme" type="button" data-scheme-toggle aria-pressed="false"><?php _e('Colour scheme', 'campus'); ?></button>
        </div>
    </div>
</footer>
</div>
<?php
if (function_exists('campus_cart_drawer')) {
    campus_cart_drawer();
}
osc_run_hook('footer');
?>
</body>
</html>
