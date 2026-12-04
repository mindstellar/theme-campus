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

// A shopper's dashboard shows recent orders as the same cards as the orders page. Everyone else gets core's dashboard.
if (!function_exists('osc_is_shopper') || !osc_is_shopper()) {
    osc_gui_view('', ABS_PATH . 'oc-includes/osclass/gui/account/user-dashboard-content.php', [
        'heading' => _m('Dashboard'),
        'title'   => trim(_m('Dashboard') . ' — ' . osc_page_title(), ' —'),
    ]);

    return;
}

require_once CAMPUS_DIR . '/cart/order-card.php';

osc_current_web_theme_path('common/header.php');

$campus_body   = osc_billing_enabled() ? campus_api('account/orders', ['limit' => 5]) : null;
$campus_orders = array_values(array_filter((array) ($campus_body['data'] ?? []), 'is_array'));
$campus_extras = campus_order_extras($campus_orders);
?>
<link rel="stylesheet" href="<?php echo osc_esc_html(campus_asset('css/account.css')); ?>">
<div class="wrap">
    <div class="acct">
        <?php echo campus_account_nav(''); ?>
        <div>
            <h1><?php _e('Your recent orders', 'campus'); ?></h1>
            <?php osc_show_flash_message(); ?>
            <?php osc_run_hook('account_page_before', 'user-dashboard'); ?>
            <div data-orders>
                <?php foreach ($campus_orders as $campus_order) {
                    echo campus_order_card($campus_order, $campus_extras, ['link' => true]);
                } ?>
            </div>
            <?php if ($campus_orders === [] && $campus_body !== null && campus_api_failed()) {
                echo campus_api_error();
            } elseif ($campus_orders === []) { ?>
                <p class="acct-empty"><?php _e('You have no orders yet.', 'campus'); ?> <a href="<?php echo osc_esc_html(osc_base_url()); ?>"><?php _e('Keep browsing', 'campus'); ?></a></p>
            <?php } else { ?>
                <p><a class="btn btn-ghost" href="<?php echo osc_esc_html((string) osc_billing_orders_url()); ?>"><?php _e('See all your orders', 'campus'); ?></a></p>
            <?php } ?>
            <?php osc_run_hook('user_dashboard'); ?>
            <?php osc_run_hook('account_page_after', 'user-dashboard'); ?>
        </div>
    </div>
</div>
<script type="application/json" id="campus-orders-i18n"><?php echo json_encode(campus_orders_i18n(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?></script>
<script src="<?php echo osc_esc_html(campus_asset('js/campus-orders.js')); ?>" defer></script>
<?php
osc_current_web_theme_path('common/footer.php');
