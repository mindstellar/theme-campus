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

// The order card used by the orders list and the single order page. Both read orders from the API.

if (!function_exists('campus_order_card')) {
    /**
     * Whether the buyer has paid for the order. A cash on delivery order counts once the cash is in.
     *
     * @param array<string,mixed> $order an order as the API sends it
     */
    function campus_order_paid(array $order): bool
    {
        $gateway = is_array($order['gateway'] ?? null) ? (string) ($order['gateway']['id'] ?? '') : '';

        return in_array($order['status'] ?? '', ['paid', 'processing', 'shipped', 'delivered'], true)
            && !($gateway === 'cod' && empty($order['paid_at']));
    }

    /**
     * The thank-you line after checkout: paid, cash on delivery, or waiting for a transfer.
     *
     * @param array<string,mixed> $order an order as the API sends it
     */
    function campus_order_thanks(array $order): string
    {
        if (campus_order_paid($order)) {
            return __('Thank you, your order is placed.', 'campus');
        }
        $gateway = is_array($order['gateway'] ?? null) ? (string) ($order['gateway']['id'] ?? '') : '';

        return $gateway === 'cod'
            ? __('Thank you, your order is placed. You pay when it arrives.', 'campus')
            : __('Thank you, your order is placed. We will start on it when payment arrives.', 'campus');
    }

    /**
     * What the cards need beyond the orders: each listing's variants (for Buy again) and the
     * files the signed-in buyer may download. One listings request however many orders there are.
     *
     * @param array<int,array<string,mixed>> $orders orders as the API sends them
     *
     * @return array{variants:array<int,array<string,int>>,downloads:array<int,array<int,array{name:string,url:string}>>}
     */
    function campus_order_extras(array $orders): array
    {
        $ids = [];
        foreach ($orders as $order) {
            foreach ((array) ($order['lines'] ?? []) as $line) {
                $id = (int) ($line['listing']['id'] ?? 0);
                if (($line['kind'] ?? '') === 'item' && $id > 0) {
                    $ids[$id] = $id;
                }
            }
        }
        $out = ['variants' => [], 'downloads' => []];
        foreach (array_chunk(array_values($ids), 50) as $chunk) {
            $body = campus_api('listings', ['ids' => implode(',', $chunk), 'fields' => 'id,product,ext', 'limit' => 50]);
            foreach ((array) ($body['data'] ?? []) as $row) {
                $id = (int) ($row['id'] ?? 0);
                if ($id <= 0) {
                    continue;
                }
                foreach ((array) ($row['product']['variants'] ?? []) as $variant) {
                    $sku = (string) ($variant['sku'] ?? '');
                    if ($sku !== '' && (int) ($variant['id'] ?? 0) > 0) {
                        $out['variants'][$id][$sku] = (int) $variant['id'];
                    }
                }
                $files = [];
                foreach ((array) ($row['ext']['digital-goods']['downloads'] ?? []) as $file) {
                    $url = (string) ($file['url'] ?? '');
                    if ($url !== '' && preg_match('#^https?://#i', $url) === 1) {
                        $files[] = ['name' => (string) ($file['name'] ?? ''), 'url' => $url];
                    }
                }
                if ($files !== []) {
                    $out['downloads'][$id] = $files;
                }
            }
        }

        return $out;
    }

    /**
     * A date from the API, in the shop's format. $short leaves the year out.
     */
    function campus_order_date(?string $iso, bool $short = false): string
    {
        if ($iso === null || $iso === '') {
            return '';
        }

        return (string) osc_format_date($iso, $short ? 'j M' : 'j M Y');
    }

    /**
     * One order as a card.
     *
     * @param array<string,mixed> $order  an API order
     * @param array<string,mixed> $extras from campus_order_extras()
     * @param array<string,mixed> $opts   `link` (bool) makes the number a link to the order page
     */
    function campus_order_card(array $order, array $extras, array $opts = []): string
    {
        $id        = (int) ($order['id'] ?? 0);
        $status    = (string) ($order['status'] ?? 'pending');
        $goods     = ($order['kind'] ?? 'goods') === 'goods';
        $ship      = is_array($order['shipping'] ?? null) ? $order['shipping'] : [];
        $total     = is_array($order['total'] ?? null) ? (string) ($order['total']['formatted'] ?? '') : '';
        $lines     = array_values(array_filter((array) ($order['lines'] ?? []), 'is_array'));
        $items     = array_values(array_filter($lines, static fn (array $l): bool => ($l['kind'] ?? '') === 'item'));
        $extra     = array_values(array_filter($lines, static fn (array $l): bool => ($l['kind'] ?? '') !== 'item' && empty($l['included'])));
        $included  = array_values(array_filter($lines, static fn (array $l): bool => ($l['kind'] ?? '') === 'tax' && !empty($l['included'])));
        $gateway   = is_array($order['gateway'] ?? null) ? (string) ($order['gateway']['id'] ?? '') : '';
        $paid      = campus_order_paid($order);

        if ($status === 'refunded' && $gateway === 'none') {
            // Nothing was paid for a free order, so nothing was refunded.
            $status = 'cancelled';
        }
        switch ($status) {
            case 'paid':
            case 'processing':
            case 'shipped':
            case 'delivered':
                $pill = ['done', 'check', __('Paid', 'campus')];
                break;
            case 'cancelled':
                $pill = ['off', 'x', __('Cancelled', 'campus')];
                break;
            case 'failed':
                $pill = ['bad', 'x', __('Payment failed', 'campus')];
                break;
            case 'refunded':
                $pill = ['off', 'return', __('Refunded', 'campus')];
                break;
            default:
                $pill = ['wait', 'cash', $gateway === 'cod' ? __('Pay on delivery', 'campus') : __('Awaiting payment', 'campus')];
        }

        $again = [];
        foreach ($items as $line) {
            $listing = (int) ($line['listing']['id'] ?? 0);
            $sku     = (string) ($line['sku'] ?? '');
            $variant = (int) ($extras['variants'][$listing][$sku] ?? 0);
            if ($variant > 0) {
                $again[] = ['v' => $variant, 'q' => max(1, (int) ($line['qty'] ?? 1))];
            }
        }
        $firstListing = '';
        foreach ($items as $line) {
            if (!empty($line['listing']['url'])) {
                $firstListing = (string) $line['listing']['url'];
                break;
            }
        }
        $documents   = array_values(array_filter((array) ($order['documents'] ?? []), static fn ($d): bool => is_array($d) && !empty($d['url'])));
        $invoice     = null;
        $notes       = [];
        foreach ($documents as $doc) {
            if (($doc['type'] ?? '') === 'invoice') {
                $invoice ??= $doc;
            } else {
                $notes[] = $doc;
            }
        }
        $invoiceUrl = $invoice !== null ? (string) $invoice['url'] : (string) ($order['receipt_url'] ?? '');
        $help        = (string) osc_contact_url();

        ob_start();
        ?>
<article class="order" id="order-<?php echo $id; ?>" data-order="<?php echo $id; ?>" data-status="<?php echo osc_esc_html($status); ?>">
    <div class="order-h">
        <dl>
            <div><dt><?php _e('Order', 'campus'); ?></dt><dd class="num"><?php
                if (!empty($opts['link'])) {
                    ?><a href="<?php echo osc_esc_html((string) osc_route_url('campus-order', ['id' => $id])); ?>"><?php echo osc_esc_html((string) ($order['number'] ?? '#' . $id)); ?></a><?php
                } else {
                    echo osc_esc_html((string) ($order['number'] ?? '#' . $id));
                }
            ?></dd></div>
            <div><dt><?php _e('Placed', 'campus'); ?></dt><dd><?php echo osc_esc_html(campus_order_date($order['placed_at'] ?? null)); ?></dd></div>
            <div><dt><?php _e('Total', 'campus'); ?></dt><dd class="num"><?php echo osc_esc_html($total); ?></dd></div>
        </dl>
        <span class="status <?php echo osc_esc_html($pill[0]); ?>" data-status-pill><?php echo campus_icon($pill[1], true); ?><span><?php echo osc_esc_html($pill[2]); ?></span></span>
    </div>
    <div class="order-b">
        <div class="olines">
            <?php if ($items === []) { ?>
                <div class="oline"><span class="file"><?php echo campus_icon('cash'); ?></span><div><b><?php echo osc_esc_html((string) ($order['label'] ?? '')); ?></b></div></div>
            <?php } ?>
            <?php foreach ($items as $line) {
                $listingId = (int) ($line['listing']['id'] ?? 0);
                $files     = $paid ? ($extras['downloads'][$listingId] ?? []) : [];
                $photo     = is_array($line['listing']['photo'] ?? null) ? $line['listing']['photo'] : null;
                $thumb     = $photo !== null ? (string) ($photo['thumbnail'] ?? $photo['preview'] ?? '') : '';
                $url       = (string) ($line['listing']['url'] ?? '');
                $opt       = [];
                foreach ((array) ($line['options'] ?? []) as $value) {
                    $opt[] = (string) $value;
                }
                $note = array_filter([implode(' · ', $opt), $files !== [] ? __('Digital download', 'campus') : sprintf(__('Qty %d', 'campus'), (int) ($line['qty'] ?? 1))]);
                $ext  = $files !== [] ? strtoupper(substr((string) pathinfo($files[0]['name'], PATHINFO_EXTENSION), 0, 4)) : '';
                ?>
                <div class="oline">
                    <?php if ($files !== []) { ?>
                        <span class="file"><?php echo osc_esc_html($ext !== '' ? $ext : __('File', 'campus')); ?></span>
                    <?php } elseif ($thumb !== '') { ?>
                        <img src="<?php echo osc_esc_html($thumb); ?>" alt="" width="64" height="64" loading="lazy">
                    <?php } else { ?>
                        <span class="file"><?php echo campus_icon('box'); ?></span>
                    <?php } ?>
                    <div>
                        <?php if ($url !== '') { ?>
                            <a href="<?php echo osc_esc_html($url); ?>"><b><?php echo osc_esc_html((string) ($line['title'] ?? '')); ?></b></a>
                        <?php } else { ?>
                            <b><?php echo osc_esc_html((string) ($line['title'] ?? '')); ?></b>
                        <?php } ?>
                        <small><?php echo osc_esc_html(implode(' · ', $note)); ?></small>
                    </div>
                    <?php if ($files !== []) { ?>
                        <span class="dl">
                            <?php foreach ($files as $file) { ?>
                                <a class="btn btn-ghost btn-sm" href="<?php echo osc_esc_html($file['url']); ?>" download><?php echo campus_icon('download', true); ?><span><?php echo osc_esc_html(count($files) > 1 ? $file['name'] : __('Download', 'campus')); ?></span></a>
                            <?php } ?>
                        </span>
                    <?php } else { ?>
                        <span class="num"><?php echo osc_esc_html((string) ($line['amount']['formatted'] ?? '')); ?></span>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>

        <?php if ($extra !== [] || ($total !== '' && empty($opts['link']))) { ?>
            <dl class="osum">
                <?php foreach ($extra as $line) { ?>
                    <div><dt><?php echo osc_esc_html((string) ($line['title'] ?? '')); ?></dt><dd class="num"><?php echo osc_esc_html((string) ($line['amount']['formatted'] ?? '')); ?></dd></div>
                <?php } ?>
                <?php if ($total !== '') { ?>
                    <div class="osum-total"><dt><?php _e('Total', 'campus'); ?></dt><dd class="num"><?php echo osc_esc_html($total); ?></dd></div>
                <?php } ?>
            </dl>
        <?php } ?>
        <?php if ($included !== []) { ?>
            <p class="otax">
                <?php foreach ($included as $line) { ?>
                    <span><?php echo osc_esc_html(sprintf(__('Includes %1$s %2$s', 'campus'), (string) ($line['title'] ?? ''), (string) ($line['unit']['formatted'] ?? ''))); ?></span>
                <?php } ?>
            </p>
        <?php } ?>

        <?php if ($goods && is_array($ship['address'] ?? null) && $status !== 'cancelled') {
            $a = $ship['address'];
            // Core writes the lines in the country's own order ("10119 Berlin"); older cores get the plain join.
            $addr = function_exists('osc_address_text')
                ? array_filter([(string) ($a['name'] ?? ''), osc_address_text(array_diff_key($a, ['name' => 1, 'phone' => 1]))])
                : array_filter([(string) ($a['name'] ?? ''), (string) ($a['line1'] ?? ''), (string) ($a['line2'] ?? ''), trim(($a['city'] ?? '') . ' ' . ($a['postcode'] ?? '')), (string) ($a['state'] ?? '')]);
            ?>
            <p class="oaddr" data-address><?php echo campus_icon('pin', true); ?><span><?php echo osc_esc_html(implode(', ', $addr)); ?></span></p>
        <?php } ?>

        <?php $payInfo = trim((string) ($order['pay_instructions'] ?? ''));
        if ($payInfo !== '' && $status === 'pending') { ?>
            <div class="order-howto">
                <b><?php _e('How to pay', 'campus'); ?></b>
                <p><?php echo osc_esc_html($payInfo); ?></p>
            </div>
        <?php } ?>

        <div class="order-a">
            <?php if (!empty($order['can_pay'])) { ?>
                <button class="btn btn-primary" type="button" data-pay-order="<?php echo $id; ?>"><span><?php _e('Pay now', 'campus'); ?></span></button>
            <?php } ?>
            <?php if ($invoiceUrl !== '') { ?>
                <a class="btn btn-ghost" href="<?php echo osc_esc_html($invoiceUrl); ?>"><?php $invoice !== null ? _e('Invoice', 'campus') : _e('Receipt', 'campus'); ?></a>
            <?php } ?>
            <?php if ($again !== [] && in_array($status, ['paid', 'processing', 'shipped', 'delivered', 'cancelled', 'refunded'], true)) { ?>
                <button class="btn btn-ghost" type="button" data-buy-again="<?php echo osc_esc_html((string) json_encode($again)); ?>"><?php _e('Buy again', 'campus'); ?></button>
            <?php } ?>
            <?php if ($paid && $firstListing !== '') { ?>
                <a class="btn btn-ghost" href="<?php echo osc_esc_html($firstListing . '#reviews'); ?>"><?php _e('Write a review', 'campus'); ?></a>
            <?php } ?>
            <?php if (!empty($order['can_cancel'])) { ?>
                <button class="btn btn-ghost" type="button" data-cancel-order="<?php echo $id; ?>" data-confirm="<?php echo osc_esc_html(__('Yes, cancel the order', 'campus')); ?>"><span><?php _e('Cancel order', 'campus'); ?></span></button>
            <?php } ?>
            <?php if ($help !== '') { ?>
                <a class="btn btn-ghost" href="<?php echo osc_esc_html($help); ?>"><?php echo osc_esc_html(__('Get help', 'campus')); ?></a>
            <?php } ?>
        </div>
        <?php if ($notes !== []) { ?>
            <p class="otax">
                <?php foreach ($notes as $doc) { ?>
                    <span><a href="<?php echo osc_esc_html((string) $doc['url']); ?>"><?php echo osc_esc_html(sprintf(__('Credit note %1$s, %2$s', 'campus'), (string) ($doc['number'] ?? ''), (string) ($doc['total']['formatted'] ?? ''))); ?></a></span>
                <?php } ?>
            </p>
        <?php } ?>
        <?php if (!empty($order['can_pay'])) { ?>
            <div class="order-pay" data-pay-intent hidden></div>
        <?php } ?>
    </div>
</article>
        <?php

        return (string) ob_get_clean();
    }

    /**
     * The words the orders script shows.
     *
     * @return array<string,string>
     */
    function campus_orders_i18n(): array
    {
        return [
            'cancelled' => __('Cancelled', 'campus'),
            'cancel_ok' => __('Order cancelled', 'campus'),
            'cancel_no' => __('We could not cancel this order. It may have been paid already.', 'campus'),
            'again_ok'  => __('Items added to your cart', 'campus'),
            'again_no'  => __('Those items are no longer available', 'campus'),
            'pay_no'    => __('We could not start the payment. Try again in a moment.', 'campus'),
        ];
    }
}
