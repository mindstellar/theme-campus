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

/*
 * Routes of the shop pages in cart/checkout.php and cart/order.php.
 * They go through render targets so they still resolve when a child of Campus is the active theme.
 */
$campus_checkout_file = 'cart/checkout.php';
$campus_order_file    = 'cart/order.php';
if (function_exists('osc_register_render_target')) {
    osc_register_render_target('campus/checkout', CAMPUS_DIR . '/cart/checkout.php');
    osc_register_render_target('campus/order', CAMPUS_DIR . '/cart/order.php');
    [$campus_checkout_file, $campus_order_file] = ['campus/checkout', 'campus/order'];
}
osc_add_route('campus-checkout', '^checkout/?(?:\?.*)?$', 'checkout', $campus_checkout_file, false, 'checkout', 'checkout', 'Checkout');
osc_add_route('campus-order', '^orders/(\d+)/?(?:\?.*)?$', 'orders/{id}', $campus_order_file, false, 'orders', 'orders', 'Order');

/**
 * Whether a visitor with no account may check out: the site document says so and core has the guest
 * helpers. An older core, or a shop with the setting off, keeps the sign-in page.
 */
function campus_guest_checkout(): bool
{
    if (!function_exists('osc_billing_guest_account_offer') || !function_exists('osc_core_url')) {
        return false;
    }
    $site = campus_api('');

    return (($site['data'] ?? $site)['guest_checkout'] ?? false) === true;
}

/**
 * Address of the checkout page.
 */
function campus_checkout_url(): string
{
    return (string) osc_route_url('campus-checkout');
}

/**
 * An order's page as the buyer sees it right after placing or paying: the thank-you line and the
 * purchase event show only there.
 */
function campus_order_placed_url(int $orderId): string
{
    $url = (string) osc_route_url('campus-order', ['id' => $orderId]);

    return $url . (str_contains($url, '?') ? '&' : '?') . 'placed=1';
}

// Order e-mails link to the buyer's order page (core 7.1 and later).
if (class_exists('mindstellar\\billing\\event\\OrderUrlResolving')) {
    osc_add_filter('billing_order_url', static function (\mindstellar\billing\event\OrderUrlResolving $event): void {
        if ($event->orderId() > 0) {
            $event->setUrl((string) osc_route_url('campus-order', ['id' => $event->orderId()]));
        }
    });
}

// A core without the typed event calls the filter with ($url, $orderId).
if (class_exists('mindstellar\\billing\\event\\OrderReturnUrlResolving')) {
    osc_add_filter('billing_order_return_url', static function (\mindstellar\billing\event\OrderReturnUrlResolving $event): void {
        if ($event->orderId() > 0) {
            $event->setUrl(campus_order_placed_url($event->orderId()));
        }
    });
} else {
    osc_add_filter('billing_order_return_url', static function ($url, $orderId = 0) {
        return (int) $orderId > 0 ? campus_order_placed_url((int) $orderId) : $url;
    });
}

if (!OC_ADMIN) {
    osc_add_hook('header', 'campus_enqueue_cart', 6);
    osc_add_filter('user_menu_filter', static function ($options) {
        $options = is_array($options) ? $options : [];
        $has = false;
        foreach ($options as $option) {
            if (is_array($option) && ($option['class'] ?? '') === 'opt_billing_orders') {
                $has = true;
            }
        }
        if (!$has && function_exists('osc_billing_enabled') && osc_billing_enabled()) {
            $options[] = ['name' => __('Your orders', 'campus'), 'url' => (string) osc_billing_orders_url(), 'class' => 'opt_billing_orders'];
        }

        return $options;
    });
}

/**
 * The cart script and styles, on every page (the drawer is in the footer).
 */
function campus_enqueue_cart(): void
{
    osc_enqueue_style('campus-cart', campus_asset('css/cart.css'));
    osc_register_script('campus-cart', campus_asset('js/campus-cart.js'));
    osc_enqueue_script('campus-cart');
}

/**
 * Words the cart script shows.
 *
 * @return array<string,string>
 */
function campus_cart_i18n(): array
{
    return [
        'added'    => __('Added', 'campus'),
        'add'      => __('Add to cart', 'campus'),
        'failed'   => __('Could not update your cart', 'campus'),
        'sold'     => __('Sold out', 'campus'),
        'unbuyable' => __('This item cannot be bought right now and was removed from your cart.', 'campus'),
        'left'     => __('Only %d left', 'campus'),
        'less'     => __('Less', 'campus'),
        'more'     => __('More', 'campus'),
        'remove'   => __('Remove', 'campus'),
        'free'     => __('You get free delivery', 'campus'),
        'more_for' => __('Add %s more for free delivery', 'campus'),
        'items'    => __('(%d)', 'campus'),
        'checkout' => __('Checkout', 'campus'),
        /* translators: 1: product name, 2: old price, 3: new price */
        'price_changed' => __('The price of %1$s changed from %2$s to %3$s.', 'campus'),
        'ok'       => __('OK', 'campus'),
    ];
}

/**
 * The cart drawer and the words its script shows. Printed by the footer on every page.
 */
function campus_cart_drawer(): void
{
    $attr = static fn (string $key, string $text): string => ' data-' . $key . '="' . osc_esc_html($text) . '"';
    ?>
<div class="cart-scrim" data-cart-scrim></div>
<aside class="drawer" data-cart-drawer role="dialog" aria-modal="true" aria-labelledby="campus-cart-title" aria-hidden="true" inert data-checkout="<?php echo osc_esc_html(campus_checkout_url()); ?>" data-shop="<?php echo osc_esc_html(osc_base_url()); ?>"<?php
    echo $attr('empty', __('Your cart is empty.', 'campus')), $attr('empty-cta', __('Browse courses', 'campus')), $attr('subtotal', __('Subtotal', 'campus')), $attr('note', __('Tax is worked out at checkout.', 'campus')), $attr('keep', __('Keep browsing', 'campus')), $attr('retry', __('Try again', 'campus')); ?>>
    <div class="dr-head">
        <h2 id="campus-cart-title"><?php _e('Your cart', 'campus'); ?> <span class="num" data-cart-heading-count></span></h2>
        <button class="icon-btn" type="button" data-cart-close aria-label="<?php echo osc_esc_html(__('Close cart', 'campus')); ?>"><?php echo campus_icon('x'); ?></button>
    </div>
    <div class="ship-meter" data-cart-meter hidden></div>
    <div class="lines" data-cart-lines aria-live="polite"></div>
    <div class="dr-foot" data-cart-foot></div>
</aside>
<script type="application/json" id="campus-cart-i18n"><?php echo json_encode(campus_cart_i18n(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?></script>
    <?php
}
