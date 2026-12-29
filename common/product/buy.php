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

global $campus_listing, $campus_title, $campus_price, $campus_lms;

// The buy box and the phone bar. Needs $campus_listing, $campus_title and $campus_price from item.php.
osc_current_web_theme_path('common/product/variants.php');
$campus_state = campus_variant_state($campus_listing);
$campus_row   = $campus_state['rows'][$campus_state['default']] ?? null;
$campus_can   = $campus_row !== null && $campus_row['in_stock'];
$campus_i18n  = [
    'out'    => __('Out of stock', 'campus'),
    'low'    => __('Only %d left', 'campus'),
    'sold'   => __('%s, sold out', 'campus'),
    'free'   => __('Free', 'campus'),
    'added'  => __('Added', 'campus'),
    'failed' => __('Could not update your cart', 'campus'),
];
$campus_jsonf  = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE;
$campus_amount = $campus_price !== null && is_numeric($campus_price['amount'] ?? null) ? (float) $campus_price['amount'] : null;
$campus_free   = $campus_row !== null ? $campus_row['free'] : $campus_amount === 0.0;
$campus_shown  = $campus_row !== null ? $campus_row['price'] : (string) ($campus_price['formatted'] ?? '');
$campus_photo  = is_array($campus_listing['photos'][0] ?? null) ? $campus_listing['photos'][0] : [];
$campus_image  = $campus_photo !== [] ? osc_resource_image([
    'photo'         => $campus_photo,
    'alt'           => '',
    'loading'       => 'eager',
    'fetchpriority' => 'high',
    'sizes'         => '(min-width: 961px) 360px, 100vw',
]) : '';
$campus_checkout = function_exists('campus_checkout_url') ? campus_checkout_url() : campus_home_url();
$campus_lms    = is_array($campus_lms) && !empty($campus_lms['is_course']) ? $campus_lms : null;
$campus_mode   = 'cart';
if ($campus_lms !== null) {
    if (!empty($campus_lms['enrolled']) && is_string($campus_lms['url'] ?? null) && $campus_lms['url'] !== '') {
        $campus_mode = 'enrolled';
    } elseif (!empty($campus_lms['free'])) {
        $campus_mode = is_string($campus_lms['enrol_url'] ?? null) && $campus_lms['enrol_url'] !== '' ? 'enrol' : 'signin';
    }
}
// Progress comes with LMS 0.3.0; an older plugin sends no counts and the box keeps the plain note.
$campus_total = $campus_mode === 'enrolled' && is_int($campus_lms['total'] ?? null) ? max(0, $campus_lms['total']) : 0;
$campus_done  = $campus_total > 0 && is_int($campus_lms['done'] ?? null) ? max(0, min($campus_lms['done'], $campus_total)) : 0;
$campus_over  = $campus_mode === 'enrolled' && ($campus_lms['completed'] ?? false) === true;
$campus_login  = $campus_mode === 'signin' ? (string) osc_user_login_url((string) ($campus_listing['url'] ?? '')) : '';
$campus_notes  = [
    'enrolled' => __('Your lessons are open. Come back any time.', 'campus'),
    'enrol'    => __('Start straight away. No payment needed.', 'campus'),
    'signin'   => __('Sign in, then start straight away. No payment needed.', 'campus'),
];
$campus_includes = $campus_lms !== null ? campus_course_includes($campus_lms) : [];
// A student already has the lessons, so the free lesson link is for visitors only.
$campus_preview  = $campus_lms !== null && $campus_mode !== 'enrolled' ? campus_own_url($campus_lms['preview_url'] ?? null) : '';
$campus_note   = $campus_notes[$campus_mode] ?? '';
if ($campus_note === '') {
    $campus_note = $campus_free ? __('Add it to your cart and check out. No payment needed.', 'campus') : __('Access starts as soon as your payment is confirmed.', 'campus');
}
?>
<div class="buybox-wrap">
    <aside class="buybox" aria-label="<?php echo osc_esc_html(__('Enrol', 'campus')); ?>" data-buybox data-listing="<?php echo (int) ($campus_listing['id'] ?? 0); ?>"<?php
    if ($campus_mode === 'cart') {
        echo $campus_lms !== null ? ' data-single-seat' : '';
        echo ' data-checkout="' . osc_esc_html($campus_checkout) . '" data-i18n="' . osc_esc_html((string) json_encode($campus_i18n, $campus_jsonf)) . '"';
        echo $campus_state['rows'] !== [] ? ' data-variants="' . osc_esc_html((string) json_encode($campus_state['rows'], $campus_jsonf)) . '"' : '';
    }
    ?>>
        <?php if ($campus_image !== '') { ?>
            <div class="buybox-media"><?php echo $campus_image; ?><?php if ($campus_preview !== '') { ?><a class="buybox-play" href="<?php echo osc_esc_html($campus_preview); ?>"><span class="play" aria-hidden="true"></span><?php echo osc_esc_html(__('Watch a free lesson', 'campus')); ?></a><?php } ?></div>
        <?php } ?>
        <div class="buybox-body">
            <?php if ($campus_shown !== '' || $campus_free) { ?>
                <div class="price-line">
                    <?php if ($campus_free) { ?>
                        <span class="big-price" data-price><?php _e('Free', 'campus'); ?></span>
                    <?php } else { ?>
                        <span class="big-price num" data-price><?php echo osc_esc_html($campus_shown); ?></span>
                    <?php } ?>
                    <?php if ($campus_row !== null) { ?>
                        <s class="num" data-was<?php echo $campus_row['off'] >= 1 ? '' : ' hidden'; ?>><?php echo osc_esc_html($campus_row['was']); ?></s>
                    <?php } ?>
                </div>
            <?php } ?>
            <?php foreach ($campus_mode === 'cart' ? $campus_state['options'] : [] as $campus_oi => $campus_o) { ?>
                <?php $campus_colour = campus_is_colour($campus_o['name']); ?>
                <div class="opt" data-option="<?php echo osc_esc_html($campus_o['name']); ?>">
                    <div class="opt-h"><span><?php echo osc_esc_html($campus_o['name']); ?>: <b data-option-value><?php echo osc_esc_html((string) ($campus_row['options'][$campus_o['name']] ?? '')); ?></b></span></div>
                    <div class="<?php echo $campus_colour ? 'colors' : 'sizes'; ?>">
                        <?php foreach ($campus_o['values'] as $campus_val) { ?>
                            <?php
                            $campus_picked = ($campus_row['options'][$campus_o['name']] ?? null) === $campus_val;
                            $campus_avail  = $campus_oi === 0;
                            foreach ($campus_state['rows'] as $campus_r) {
                                $campus_ok = $campus_r['in_stock'] && ($campus_r['options'][$campus_o['name']] ?? null) === $campus_val;
                                for ($campus_j = 0; $campus_ok && $campus_j < $campus_oi; $campus_j++) {
                                    $campus_pn = $campus_state['options'][$campus_j]['name'];
                                    $campus_ok = ($campus_r['options'][$campus_pn] ?? null) === ($campus_row['options'][$campus_pn] ?? null);
                                }
                                if ($campus_ok) {
                                    $campus_avail = true;
                                    break;
                                }
                            }
                            $campus_img = '';
                            if ($campus_colour) {
                                foreach ($campus_state['rows'] as $campus_r) {
                                    if (($campus_r['options'][$campus_o['name']] ?? null) === $campus_val && $campus_r['photo'] !== null) {
                                        $campus_img = $campus_r['photo']['thumb'];
                                        break;
                                    }
                                }
                            }
                            ?>
                            <button type="button" data-value="<?php echo osc_esc_html($campus_val); ?>" aria-pressed="<?php echo $campus_picked ? 'true' : 'false'; ?>"<?php echo $campus_avail ? '' : ' class="sold"'; ?><?php
                            if ($campus_colour) {
                                echo ' aria-label="' . osc_esc_html($campus_val) . '"';
                            } elseif (!$campus_avail) {
                                echo ' aria-label="' . osc_esc_html(sprintf(__('%s, sold out', 'campus'), $campus_val)) . '"';
                            }
                            ?>><?php
                            if ($campus_colour && $campus_img !== '') {
                                echo '<img src="' . osc_esc_html($campus_img) . '" alt="" loading="lazy">';
                            } elseif ($campus_colour) {
                                echo '<span aria-hidden="true">' . osc_esc_html(mb_strtoupper(mb_substr($campus_val, 0, 1))) . '</span>';
                            } else {
                                echo osc_esc_html($campus_val);
                            }
                            ?></button>
                        <?php } ?>
                    </div>
                </div>
            <?php } ?>
            <?php if ($campus_mode === 'enrolled') { ?>
                <p class="enrolled-note"><?php echo campus_icon('check'); ?><?php
                if ($campus_over) {
                    _e('Completed', 'campus');
                } elseif ($campus_total > 0) {
                    /* translators: 1: lessons done, 2: lessons in the course */
                    echo osc_esc_html(sprintf(__('You are enrolled · %1$d of %2$d done', 'campus'), $campus_done, $campus_total));
                } else {
                    _e('You are enrolled', 'campus');
                }
                ?></p>
                <a class="btn btn-lg btn-block" href="<?php echo osc_esc_html((string) $campus_lms['url']); ?>"><?php echo osc_esc_html($campus_over ? __('Review lessons', 'campus') : __('Continue learning', 'campus')); ?></a>
            <?php } elseif ($campus_mode === 'enrol') { ?>
                <form class="enrol-form" method="post" action="<?php echo osc_esc_html((string) $campus_lms['enrol_url']); ?>">
                    <?php echo campus_language_field(); ?>
                    <input type="hidden" name="course" value="<?php echo (int) ($campus_listing['id'] ?? 0); ?>">
                    <button class="btn btn-lg btn-block" type="submit"><?php _e('Enrol for free', 'campus'); ?></button>
                </form>
            <?php } elseif ($campus_mode === 'signin') { ?>
                <a class="btn btn-lg btn-block" href="<?php echo osc_esc_html($campus_login); ?>"><?php _e('Sign in to enrol', 'campus'); ?></a>
            <?php } else { ?>
                <p class="stock out" data-stock aria-live="polite"<?php echo $campus_can ? ' hidden' : ''; ?>><?php echo osc_esc_html(__('Out of stock', 'campus')); ?></p>
                <button class="btn btn-lg btn-block" type="button" data-add<?php echo $campus_can ? '' : ' disabled'; ?>><span data-add-label><?php _e('Add to cart', 'campus'); ?></span></button>
                <button class="btn btn-secondary btn-block" type="button" data-buy-now<?php echo $campus_can ? '' : ' disabled'; ?>><?php _e('Buy now', 'campus'); ?></button>
            <?php } ?>
            <p class="small"><?php echo osc_esc_html($campus_note); ?></p>
            <?php if ($campus_preview !== '' && $campus_image === '') { ?>
                <a class="buybox-play-link" href="<?php echo osc_esc_html($campus_preview); ?>"><?php echo osc_esc_html(__('Watch a free lesson', 'campus')); ?></a>
            <?php } ?>
            <?php if ($campus_includes !== []) { ?>
                <div class="includes">
                    <h3><?php echo osc_esc_html(__('This course includes', 'campus')); ?></h3>
                    <ul>
                        <?php foreach ($campus_includes as $campus_inc) { ?>
                            <li><span class="inc inc-<?php echo osc_esc_html($campus_inc[0]); ?>" aria-hidden="true"></span><?php echo osc_esc_html($campus_inc[1]); ?></li>
                        <?php } ?>
                    </ul>
                </div>
            <?php } ?>
        </div>
    </aside>
</div>
<div class="buy-bar" data-buy-bar aria-label="<?php echo osc_esc_html(__('Enrol', 'campus')); ?>">
    <?php if ($campus_mode === 'enrolled') { ?>
        <?php if ($campus_over) { ?>
            <div class="buy-bar-price"><b><?php _e('Completed', 'campus'); ?></b><small><?php _e('Your lessons are open', 'campus'); ?></small></div>
        <?php } elseif ($campus_total > 0) { ?>
            <div class="buy-bar-price"><b class="num"><?php
                /* translators: 1: lessons and quizzes done, 2: all of them in the course; "done" follows on the next line */
                echo osc_esc_html(sprintf(__('%1$d of %2$d', 'campus'), $campus_done, $campus_total));
            ?></b><small><?php _e('done', 'campus'); ?></small></div>
        <?php } else { ?>
            <div class="buy-bar-price"><b><?php _e('Enrolled', 'campus'); ?></b><small><?php _e('Your lessons are open', 'campus'); ?></small></div>
        <?php } ?>
        <a class="btn" href="<?php echo osc_esc_html((string) $campus_lms['url']); ?>"><?php echo osc_esc_html($campus_over ? __('Review', 'campus') : __('Continue', 'campus')); ?></a>
    <?php } elseif ($campus_mode === 'enrol' || $campus_mode === 'signin') { ?>
        <div class="buy-bar-price"><b><?php _e('Free', 'campus'); ?></b><small><?php echo osc_esc_html($campus_mode === 'enrol' ? __('No payment', 'campus') : __('Sign in to start', 'campus')); ?></small></div>
        <?php if ($campus_mode === 'enrol') { ?>
            <form class="enrol-form" method="post" action="<?php echo osc_esc_html((string) $campus_lms['enrol_url']); ?>">
                <?php echo campus_language_field(); ?>
                <input type="hidden" name="course" value="<?php echo (int) ($campus_listing['id'] ?? 0); ?>">
                <button class="btn" type="submit"><?php _e('Enrol for free', 'campus'); ?></button>
            </form>
        <?php } else { ?>
            <a class="btn" href="<?php echo osc_esc_html($campus_login); ?>"><?php _e('Sign in to enrol', 'campus'); ?></a>
        <?php } ?>
    <?php } else { ?>
        <div class="buy-bar-price"><b<?php echo $campus_free ? '' : ' class="num"'; ?> data-bar-price><?php echo $campus_free ? osc_esc_html(__('Free', 'campus')) : osc_esc_html($campus_shown); ?></b><small><?php echo osc_esc_html($campus_free ? __('No payment', 'campus') : __('Pay once', 'campus')); ?></small></div>
        <button class="btn" type="button" data-add<?php echo $campus_can ? '' : ' disabled'; ?>><span data-add-label><?php _e('Add to cart', 'campus'); ?></span></button>
    <?php } ?>
</div>
