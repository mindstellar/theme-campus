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

// Rendered by core's custom route. The page is a shell: the summary, delivery methods and payment
// methods come from GET cart/quote. A signed-in buyer's script places the order with POST
// account/orders; a guest's posts to core's guest checkout, which asks for the captcha.

$campus_co_css = campus_asset('css/checkout.css');
$campus_co_js  = campus_asset('js/campus-checkout.js');

$campus_guest = !osc_is_web_user_logged_in() && campus_guest_checkout();

if (!osc_is_web_user_logged_in() && !$campus_guest) {
    // Both links carry this page as `return`, so signing in or registering comes back here.
    ?>
<link rel="stylesheet" href="<?php echo osc_esc_html($campus_co_css); ?>">
<div class="wrap">
    <div class="co-gate">
        <h1><?php _e('Checkout', 'campus'); ?></h1>
        <p><?php _e('Sign in to place your order. Your cart stays as it is.', 'campus'); ?></p>
        <p class="co-gate-links">
            <a class="btn btn-primary" href="<?php echo osc_esc_html(osc_user_login_url(campus_checkout_url())); ?>"><?php _e('Sign in', 'campus'); ?></a>
            <a class="btn btn-ghost" href="<?php echo osc_esc_html(osc_register_account_url(campus_checkout_url())); ?>"><?php _e('Create an account', 'campus'); ?></a>
        </p>
    </div>
</div>
    <?php
    return;
}

$campus_me   = $campus_guest ? [] : (array) ((campus_api('account') ?? [])['data'] ?? []);
$campus_loc  = (array) ($campus_me['location'] ?? []);
$campus_pick = static function ($place): string {
    if (is_array($place)) {
        return trim((string) ($place['name'] ?? ''));
    }

    return trim((string) $place);
};
$campus_country = $campus_pick($campus_loc['country'] ?? '');
$campus_countries = [];
foreach ((array) osc_get_countries() as $campus_row) {
    $campus_code = (string) ($campus_row['pk_c_code'] ?? '');
    if ($campus_code !== '') {
        $campus_countries[$campus_code] = (string) ($campus_row['s_name'] ?? $campus_code);
    }
}
$campus_country_code = '';
if (is_array($campus_loc['country'] ?? null)) {
    $campus_country_code = strtoupper((string) ($campus_loc['country']['code'] ?? $campus_loc['country']['id'] ?? ''));
} elseif (isset($campus_countries[strtoupper($campus_country)])) {
    $campus_country_code = strtoupper($campus_country);
}
if (!isset($campus_countries[$campus_country_code])) {
    $campus_country_code = (string) array_key_first($campus_countries);
}

$campus_order_url = campus_order_placed_url(987654321);
$campus_order_url = str_replace('987654321', '{id}', $campus_order_url);
$campus_co_i18n   = [
    'required'   => __('This field is required.', 'campus'),
    'free'       => __('Free', 'campus'),
    'empty'      => __('Your cart is empty.', 'campus'),
    'back'       => __('Back to the shop', 'campus'),
    'qty'        => __('Qty %d', 'campus'),
    'left'       => __('Only %d left', 'campus'),
    'sold'       => __('Sold out', 'campus'),
    'fix_cart'   => __('Some items need your attention. Change them in your cart.', 'campus'),
    'no_pay'     => __('No payment method is available right now.', 'campus'),
    'free_pay'   => __('No payment needed.', 'campus'),
    'fee'        => __('+%s', 'campus'),
    'placing'    => __('Placing your order…', 'campus'),
    'place'      => __('Place order', 'campus'),
    'failed'     => __('We could not place your order. Please try again.', 'campus'),
    'quote_fail' => __('We could not price your cart. Please try again.', 'campus'),
    'offline'    => __('You are offline. Check your connection and try again.', 'campus'),
    'slow'       => __('Too many tries. Wait a minute and try again.', 'campus'),
    'retry'      => __('Try again', 'campus'),
    'unavail'    => __('That payment method is not available. Pick another.', 'campus'),
    'see_orders' => __('See your orders', 'campus'),
    /* translators: 1: unpaid bank transfer orders held, 2: most that may be held */
    'open_one'   => _n('You have %1$d unpaid bank transfer order. You can hold %2$d at once.', 'You have %1$d unpaid bank transfer orders. You can hold %2$d at once.', 1, 'campus'),
    /* translators: 1: unpaid bank transfer orders held, 2: most that may be held */
    'open_many'  => _n('You have %1$d unpaid bank transfer order. You can hold %2$d at once.', 'You have %1$d unpaid bank transfer orders. You can hold %2$d at once.', 2, 'campus'),
    'open_blocked' => __('Pay for or cancel an unpaid bank transfer order first.', 'campus'),
    'l_subtotal' => __('Subtotal', 'campus'),
    'l_delivery' => __('Delivery', 'campus'),
    'l_discount' => __('Discount', 'campus'),
    'l_tax'      => __('Tax', 'campus'),
    'l_fee'      => __('Fee', 'campus'),
    'l_total'    => __('Total', 'campus'),
    'redirect'   => __('Taking you to payment…', 'campus'),
    'coupon_bad' => __('Enter a valid coupon code.', 'campus'),
    /* translators: 1: tax name such as GST, 2: amount */
    'includes'   => __('Includes %1$s %2$s', 'campus'),
    'tax_name'   => __('tax', 'campus'),
    'tax_later'  => __('Tax is worked out once you enter your address.', 'campus'),
    'email_bad'  => __('Enter a valid e-mail address.', 'campus'),
    'captcha'    => __('Complete the security check, then place your order.', 'campus'),
    'bank_off'   => __('Not available: this e-mail has an unpaid bank transfer order.', 'campus'),
    'course_title' => __('Courses need an account', 'campus'),
    'course_text'  => __('Sign in or create an account to take these courses. Your cart stays as it is.', 'campus'),
];
?>
<link rel="stylesheet" href="<?php echo osc_esc_html($campus_co_css); ?>">
<div class="wrap">
    <form class="co" method="post" data-checkout<?php echo $campus_guest ? ' data-guest data-guest-url="' . osc_esc_html((string) osc_core_url('billing_guest_checkout')) . '"' : ''; ?> data-order-url="<?php echo osc_esc_html($campus_order_url); ?>" data-orders-url="<?php echo osc_esc_html((string) osc_billing_orders_url()); ?>" data-shop="<?php echo osc_esc_html(osc_base_url()); ?>" novalidate>
        <div class="co-steps">
            <h1><?php _e('Checkout', 'campus'); ?></h1>
            <?php if ($campus_guest) { ?>
                <p class="co-signin"><span><?php echo campus_icon('user', true); ?><?php _e('Have an account? Sign in for a faster checkout.', 'campus'); ?></span><a href="<?php echo osc_esc_html(osc_user_login_url(campus_checkout_url())); ?>"><?php _e('Sign in', 'campus'); ?></a></p>
            <?php } ?>
            <p class="co-top-err" data-top-err role="alert" tabindex="-1" hidden></p>
            <p class="co-open-orders" data-open-orders hidden></p>
            <a class="co-top" href="#co-summary" data-co-top hidden><span><?php _e('Total', 'campus'); ?></span><b class="num" data-co-top-total></b></a>

            <section class="co-sec" data-step="contact">
                <h2><i>1</i><?php _e('Contact', 'campus'); ?></h2>
                <div class="fields">
                    <?php if ($campus_guest) { ?>
                    <label class="field full" data-field="email"><?php _e('Email', 'campus'); ?>
                        <input type="email" name="email" value="" autocomplete="email" required>
                        <span class="help"><?php _e('Your order updates and a link to this order go here. No account needed.', 'campus'); ?></span>
                        <span class="err" hidden></span>
                    </label>
                    <?php } else { ?>
                    <label class="field full"><?php _e('Email', 'campus'); ?>
                        <input type="email" name="email" value="<?php echo osc_esc_html((string) ($campus_me['email'] ?? osc_logged_user_email())); ?>" autocomplete="email" readonly>
                    </label>
                    <?php } ?>
                </div>
            </section>

            <section class="co-sec" data-step="address">
                <h2><i>2</i><?php _e('Delivery address', 'campus'); ?></h2>
                <?php if (!$campus_guest && function_exists('osc_address_picker')) {
                    osc_address_picker();
                } ?>
                <div class="fields" data-address-form>
                    <label class="field" data-field="name"><?php _e('Full name', 'campus'); ?>
                        <input name="name" value="<?php echo osc_esc_html((string) ($campus_me['name'] ?? '')); ?>" autocomplete="name" required>
                        <span class="err" hidden></span>
                    </label>
                    <label class="field" data-field="phone"><?php _e('Phone', 'campus'); ?>
                        <input name="phone" value="<?php echo osc_esc_html((string) ($campus_me['phone_mobile'] ?? '')); ?>" inputmode="tel" autocomplete="tel" required>
                        <span class="err" hidden></span>
                    </label>
                    <div data-address-fields>
                        <div class="field full" data-field="line1" data-address-field="line1">
                            <label for="co-line1"><?php _e('Address', 'campus'); ?></label>
                            <input id="co-line1" name="line1" value="<?php echo osc_esc_html((string) ($campus_me['address'] ?? '')); ?>" autocomplete="address-line1" required>
                            <span class="err" hidden></span>
                        </div>
                        <div class="field full" data-field="line2" data-address-field="line2">
                            <label for="co-line2"><?php _e('Apartment, suite, etc.', 'campus'); ?></label>
                            <input id="co-line2" name="line2" value="" autocomplete="address-line2">
                            <span class="err" hidden></span>
                        </div>
                        <div class="field" data-field="postcode" data-address-field="postcode">
                            <label for="co-postcode"><?php _e('Postcode', 'campus'); ?></label>
                            <input id="co-postcode" name="postcode" value="<?php echo osc_esc_html((string) ($campus_me['zip'] ?? '')); ?>" autocomplete="postal-code">
                            <span class="err" hidden></span>
                        </div>
                        <div class="field" data-field="city" data-address-field="city">
                            <label for="co-city"><?php _e('City', 'campus'); ?></label>
                            <input id="co-city" name="city" value="<?php echo osc_esc_html($campus_pick($campus_loc['city'] ?? '')); ?>" autocomplete="address-level2" required>
                            <span class="err" hidden></span>
                        </div>
                        <div class="field" data-field="state" data-address-field="state">
                            <label for="co-state"><?php _e('State', 'campus'); ?></label>
                            <input id="co-state" name="state" value="<?php echo osc_esc_html($campus_pick($campus_loc['region'] ?? '')); ?>" autocomplete="address-level1" required>
                            <span class="err" hidden></span>
                        </div>
                    </div>
                    <?php if (count($campus_countries) === 1) { ?>
                        <input type="hidden" name="country" value="<?php echo osc_esc_html($campus_country_code); ?>">
                    <?php } else { ?>
                    <div class="field" data-field="country">
                        <label for="co-country"><?php _e('Country', 'campus'); ?></label>
                        <select id="co-country" name="country" autocomplete="country">
                            <?php foreach ($campus_countries as $campus_code => $campus_name) { ?>
                                <option value="<?php echo osc_esc_html($campus_code); ?>"<?php echo $campus_code === $campus_country_code ? ' selected' : ''; ?>><?php echo osc_esc_html($campus_name); ?></option>
                            <?php } ?>
                        </select>
                        <span class="err" hidden></span>
                    </div>
                    <?php } ?>
                    <?php if (!$campus_guest && function_exists('osc_address_save_field')) {
                        osc_address_save_field();
                    } ?>
                </div>
            </section>

            <section class="co-sec" data-step="delivery">
                <h2><i>3</i><?php _e('Delivery', 'campus'); ?></h2>
                <div class="radios" data-shipping></div>
            </section>

            <section class="co-sec" data-step="details" hidden>
                <h2><i>4</i><?php _e('More details', 'campus'); ?></h2>
                <div class="fields" data-extra-fields></div>
            </section>

            <section class="co-sec" data-step="payment">
                <h2><i>4</i><?php _e('Payment', 'campus'); ?></h2>
                <div>
                    <p class="co-free-pay" data-free-pay role="status"></p>
                    <div class="radios" data-gateways></div>
                </div>
                <p class="err field-err" data-gateway-err hidden></p>
            </section>
        </div>

        <aside class="summary" id="co-summary" data-summary aria-label="<?php echo osc_esc_html(__('Order summary', 'campus')); ?>">
            <h2><?php _e('Your order', 'campus'); ?></h2>
            <div data-price-notes hidden></div>
            <div class="co-lines" data-lines></div>
            <hr class="hr">
            <div class="coupon" data-coupon>
                <label class="sr" for="co-code"><?php _e('Coupon code', 'campus'); ?></label>
                <input id="co-code" data-coupon-input placeholder="<?php echo osc_esc_html(__('Coupon code', 'campus')); ?>" autocomplete="off" autocapitalize="characters" maxlength="40" aria-describedby="co-code-err">
                <button class="btn btn-ghost" type="button" data-coupon-apply><?php _e('Apply', 'campus'); ?></button>
            </div>
            <p class="err field-err" id="co-code-err" data-coupon-err role="alert" hidden></p>
            <div class="applied-code" data-coupon-ok hidden>
                <span data-coupon-label></span>
                <span class="num" data-coupon-amt></span>
                <button class="linkbtn" type="button" data-coupon-remove><?php _e('Remove', 'campus'); ?></button>
            </div>
            <div data-totals></div>
            <p class="co-note" data-tax-note hidden></p>
            <p class="co-alert" data-alert role="alert" hidden></p>
            <?php if ($campus_guest) {
                ob_start();
                osc_show_captcha('checkout');
                $campus_captcha = (string) ob_get_clean(); ?>
                <div class="co-free" data-free-account hidden>
                    <b data-free-title><?php _e('Free orders need an account', 'campus'); ?></b>
                    <p data-free-text><?php _e('Sign in or create an account to get these items. Your cart stays as it is.', 'campus'); ?></p>
                    <div class="row">
                        <a class="btn btn-primary" href="<?php echo osc_esc_html(osc_user_login_url(campus_checkout_url())); ?>"><?php _e('Sign in', 'campus'); ?></a>
                        <a class="btn btn-ghost" href="<?php echo osc_esc_html(osc_register_account_url(campus_checkout_url())); ?>"><?php _e('Create an account', 'campus'); ?></a>
                    </div>
                </div>
                <?php if (trim($campus_captcha) !== '') { ?>
                    <div class="osc-captcha" data-captcha>
                        <span class="osc-captcha-label"><?php _e('Security check', 'campus'); ?></span>
                        <?php echo $campus_captcha; ?>
                    </div>
                <?php }
            } ?>
            <button class="btn btn-primary btn-block" type="submit" data-place disabled>
                <svg class="ico sm" aria-hidden="true"><use href="#i-lock"/></svg><span><?php _e('Place order', 'campus'); ?></span>
            </button>
            <p class="secure" data-secure hidden><svg class="ico sm" aria-hidden="true"><use href="#i-shield"/></svg><?php _e('Your payment details never touch our server.', 'campus'); ?></p>
            <noscript><p class="co-alert"><?php _e('Checkout needs JavaScript. Please turn it on to place your order.', 'campus'); ?></p></noscript>
        </aside>
    </form>
    <?php if (function_exists('osc_address_form_script')) {
        osc_address_form_script();
    } ?>
</div>
<script type="application/json" id="campus-checkout-i18n"><?php echo json_encode($campus_co_i18n, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?></script>
<script src="<?php echo osc_esc_html($campus_co_js); ?>" defer></script>
