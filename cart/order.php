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

// One order, at orders/<id>. Rendered by core's custom route inside the shop header and footer.
require_once CAMPUS_DIR . '/cart/order-card.php';

$campus_css = campus_asset('css/account.css');

if (!osc_is_web_user_logged_in()) {
    ?>
<link rel="stylesheet" href="<?php echo osc_esc_html($campus_css); ?>">
<div class="wrap">
    <div class="acct-gate">
        <h1><?php _e('Your order', 'campus'); ?></h1>
        <p><?php _e('Sign in to see your order.', 'campus'); ?></p>
        <p><a class="btn btn-primary" href="<?php echo osc_esc_html(osc_user_login_url((string) osc_route_url('campus-order', ['id' => Params::getParamInt('id')]))); ?>"><?php _e('Sign in', 'campus'); ?></a></p>
    </div>
</div>
    <?php
    return;
}

$campus_id    = Params::getParamInt('id');
$campus_body  = $campus_id > 0 ? campus_api('account/orders/' . $campus_id) : null;
$campus_order = is_array($campus_body['data'] ?? null) ? $campus_body['data'] : null;
?>
<link rel="stylesheet" href="<?php echo osc_esc_html($campus_css); ?>">
<div class="wrap">
    <div class="acct">
        <?php echo campus_account_nav('orders'); ?>
        <div>
            <?php if ($campus_order === null && campus_api_failed()) {
                if (!headers_sent()) {
                    http_response_code(503);
                } ?>
                <h1><?php _e('Your order', 'campus'); ?></h1>
                <?php echo campus_api_error(); ?>
            <?php } elseif ($campus_order === null) {
                if (!headers_sent()) {
                    http_response_code(404);
                } ?>
                <h1><?php _e('Order not found', 'campus'); ?></h1>
                <p class="acct-empty"><?php _e('We could not find that order in your account.', 'campus'); ?> <a href="<?php echo osc_esc_html((string) osc_billing_orders_url()); ?>"><?php _e('See all your orders', 'campus'); ?></a></p>
            <?php } else { ?>
                <h1><?php echo osc_esc_html(sprintf(__('Order %s', 'campus'), (string) $campus_order['number'])); ?></h1>
                <?php if (Params::getParamInt('placed') === 1) { ?>
                    <p class="acct-thanks" role="status"><?php echo campus_icon('check', true); ?><span><?php echo osc_esc_html(campus_order_thanks($campus_order)); ?></span></p>
                <?php } ?>
                <div data-orders>
                    <?php echo campus_order_card($campus_order, campus_order_extras([$campus_order])); ?>
                </div>
                <p><a class="btn btn-ghost" href="<?php echo osc_esc_html((string) osc_billing_orders_url()); ?>"><?php _e('All your orders', 'campus'); ?></a></p>
            <?php } ?>
        </div>
    </div>
</div>
<script type="application/json" id="campus-orders-i18n"><?php echo json_encode(campus_orders_i18n(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?></script>
<script src="<?php echo osc_esc_html(campus_asset('js/campus-orders.js')); ?>" defer></script>
