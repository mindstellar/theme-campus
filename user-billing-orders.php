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

// Core's orders page, drawn in the shop's own style. Gateways send the buyer back here after paying;
// ?placed=<id> adds a thank-you line.
require_once CAMPUS_DIR . '/cart/order-card.php';

osc_current_web_theme_path('common/header.php');

$campus_cursor = Params::getParamString('cursor');
if (preg_match('/^[A-Za-z0-9_=.-]{1,512}$/', $campus_cursor) !== 1) {
    $campus_cursor = '';
}
$campus_body   = campus_api('account/orders', ['limit' => 10, 'cursor' => $campus_cursor]);
$campus_orders = array_values(array_filter((array) ($campus_body['data'] ?? []), 'is_array'));
$campus_extras = campus_order_extras($campus_orders);
$campus_next   = '';
if (is_string($campus_body['links']['next'] ?? null)) {
    parse_str((string) parse_url($campus_body['links']['next'], PHP_URL_QUERY), $campus_q);
    $campus_after = is_string($campus_q['cursor'] ?? null) ? $campus_q['cursor'] : '';
    if (preg_match('/^[A-Za-z0-9_=.-]{1,512}$/', $campus_after) === 1) {
        $campus_next = osc_billing_orders_url() . (str_contains((string) osc_billing_orders_url(), '?') ? '&' : '?') . 'cursor=' . rawurlencode($campus_after);
    }
}

$campus_placed = Params::getParamInt('placed');
$campus_thanks = '';
foreach ($campus_orders as $campus_order) {
    if ($campus_placed > 0 && (int) $campus_order['id'] === $campus_placed) {
        $campus_thanks = campus_order_thanks($campus_order);
    }
}
?>
<link rel="stylesheet" href="<?php echo osc_esc_html(campus_asset('css/account.css')); ?>">
<div class="wrap">
    <div class="acct">
        <?php echo campus_account_nav('orders'); ?>
        <div>
            <h1><?php _e('Your orders', 'campus'); ?></h1>
            <?php if ($campus_thanks !== '') { ?>
                <p class="acct-thanks" role="status"><?php echo campus_icon('check', true); ?><span><?php echo osc_esc_html($campus_thanks); ?></span></p>
            <?php } ?>
            <div data-orders>
                <?php foreach ($campus_orders as $campus_order) {
                    echo campus_order_card($campus_order, $campus_extras, ['link' => true]);
                } ?>
            </div>
            <?php if ($campus_orders === [] && campus_api_failed()) {
                echo campus_api_error();
            } elseif ($campus_orders === []) { ?>
                <p class="acct-empty"><?php _e('You have no orders yet.', 'campus'); ?> <a href="<?php echo osc_esc_html(osc_base_url()); ?>"><?php _e('Keep browsing', 'campus'); ?></a></p>
            <?php } ?>
            <?php if ($campus_next !== '') { ?>
                <p><a class="btn btn-ghost" href="<?php echo osc_esc_html($campus_next); ?>"><?php _e('Older orders', 'campus'); ?></a></p>
            <?php } ?>
        </div>
    </div>
</div>
<script type="application/json" id="campus-orders-i18n"><?php echo json_encode(campus_orders_i18n(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?></script>
<script src="<?php echo osc_esc_html(campus_asset('js/campus-orders.js')); ?>" defer></script>
<?php
osc_current_web_theme_path('common/footer.php');
