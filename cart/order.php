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
$campus_id  = Params::getParamInt('id');
$campus_key = Params::getParamString('key', false, false, false);
if (preg_match('/^[A-Za-z0-9_.~-]{1,1024}$/', $campus_key) !== 1) {
    $campus_key = '';
}

// A guest opens an order by its link: the key is the only proof, and any refusal is the same "gone" page.
$campus_guest_order = null;
if ($campus_key !== '' && $campus_id > 0 && function_exists('osc_billing_guest_account_offer')) {
    $campus_guest_body  = campus_api('guest/orders/' . $campus_id, ['key' => $campus_key]);
    $campus_guest_order = is_array($campus_guest_body['data'] ?? null) ? $campus_guest_body['data'] : null;
    if (!headers_sent()) {
        header('Cache-Control: private, no-store');
        header('Referrer-Policy: no-referrer');
        header('X-Robots-Tag: noindex');
    }
}

if ($campus_guest_order !== null) {
    $campus_extras = campus_order_extras([$campus_guest_order]);
    $campus_extras['downloads'] = [];
    ?>
<link rel="stylesheet" href="<?php echo osc_esc_html($campus_css); ?>">
<div class="wrap">
    <div class="gorder">
        <h1><?php echo osc_esc_html(sprintf(__('Order %s', 'campus'), (string) $campus_guest_order['number'])); ?></h1>
        <?php if (Params::getParamInt('placed') === 1) { ?>
            <p class="acct-thanks" role="status"><?php echo campus_icon('check', true); ?><span><?php echo osc_esc_html(campus_order_thanks($campus_guest_order)); ?></span></p>
        <?php } ?>
        <?php $campus_sent_to = (string) ($campus_guest_order['buyer']['email'] ?? ''); ?>
        <p class="gorder-sent"><?php echo sprintf(osc_esc_html(__('We sent the order details to %s, with a link back to this page.', 'campus')), '<b>' . osc_esc_html($campus_sent_to !== '' ? $campus_sent_to : __('your e-mail', 'campus')) . '</b>'); ?></p>
        <div data-orders data-guest-key="<?php echo osc_esc_html($campus_key); ?>">
            <?php echo campus_order_card($campus_guest_order, $campus_extras, ['key' => $campus_key]); ?>
        </div>
        <?php // With the REST API off, Pay now and Cancel post this form to core's guest order actions instead. ?>
        <form class="nocsrf" method="post" action="<?php echo osc_esc_html(osc_base_url(true)); ?>" data-guest-post hidden>
            <?php echo osc_csrf_token_form(); ?>
            <input type="hidden" name="page" value="billing">
            <input type="hidden" name="action" value="">
            <input type="hidden" name="id" value="<?php echo (int) $campus_id; ?>">
            <input type="hidden" name="key" value="<?php echo osc_esc_html($campus_key); ?>">
        </form>
        <?php osc_billing_guest_account_offer($campus_id); ?>
        <p class="gorder-private"><?php echo campus_icon('lock', true); ?><span><?php _e('Anyone with the link to this page can see this order. Do not share it.', 'campus'); ?></span></p>
    </div>
</div>
<script type="application/json" id="campus-orders-i18n"><?php echo json_encode(campus_orders_i18n(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?></script>
<script src="<?php echo osc_esc_html(campus_asset('js/campus-orders.js')); ?>" defer></script>
    <?php
    return;
}

if ($campus_key !== '' && !osc_is_web_user_logged_in() && function_exists('osc_billing_guest_account_offer')) {
    if (campus_api_failed()) {
        if (!headers_sent()) {
            http_response_code(503);
        }
        ?>
<link rel="stylesheet" href="<?php echo osc_esc_html($campus_css); ?>">
<div class="wrap"><div class="gone"><h1><?php _e('Your order', 'campus'); ?></h1><?php echo campus_api_error(); ?></div></div>
        <?php
        return;
    }
    if (!headers_sent()) {
        http_response_code(404);
    }
    ?>
<link rel="stylesheet" href="<?php echo osc_esc_html($campus_css); ?>">
<div class="wrap">
    <div class="gone">
        <h1><?php _e('This link no longer works', 'campus'); ?></h1>
        <p><?php _e('This order now belongs to an account, or the link is too old. Sign in to see it. If you never made an account, ask us and we will send a new link.', 'campus'); ?></p>
        <div class="row">
            <a class="btn btn-primary" href="<?php echo osc_esc_html(osc_user_login_url((string) osc_route_url('campus-order', ['id' => $campus_id]))); ?>"><?php _e('Sign in', 'campus'); ?></a>
            <a class="btn btn-ghost" href="<?php echo osc_esc_html((string) osc_contact_url()); ?>"><?php _e('Contact us', 'campus'); ?></a>
        </div>
    </div>
</div>
    <?php
    return;
}

if (!osc_is_web_user_logged_in()) {
    ?>
<link rel="stylesheet" href="<?php echo osc_esc_html($campus_css); ?>">
<div class="wrap">
    <div class="acct-gate">
        <h1><?php _e('Your order', 'campus'); ?></h1>
        <p><?php _e('Sign in to see your order.', 'campus'); ?></p>
        <p><a class="btn btn-primary" href="<?php echo osc_esc_html(osc_user_login_url((string) osc_route_url('campus-order', ['id' => $campus_id]))); ?>"><?php _e('Sign in', 'campus'); ?></a></p>
    </div>
</div>
    <?php
    return;
}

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
