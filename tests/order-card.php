<?php
/*
 * This file is part of Campus, a Shopclass (Mindstellar) theme.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 *
 * Distributed under the GNU General Public License v3.0 or later. See LICENSE.
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

/**
 * cart/order-card.php: a free order taken back reads Cancelled, a paid one Refunded.
 * Usage:  php tests/order-card.php
 */

declare(strict_types=1);

define('ABS_PATH', '/');
require_once __DIR__ . '/lib/stubs.php';
function campus_icon(string $name, bool $small = false): string
{
    return '';
}
function osc_contact_url(): string
{
    return '/contact';
}
function osc_format_date(string $date, string $format = ''): string
{
    return $date;
}
function osc_address_text(array $address): string
{
    return '';
}

require dirname(__DIR__) . '/cart/order-card.php';

$card = static fn (string $gateway): string => campus_order_card(
    ['id' => 7, 'number' => '#7', 'kind' => 'goods', 'status' => 'refunded', 'gateway' => ['id' => $gateway, 'name' => $gateway], 'lines' => []],
    ['variants' => [], 'downloads' => []]
);
$checks = [
    'a free order reads Cancelled' => str_contains($card('none'), 'Cancelled') && !str_contains($card('none'), 'Refunded'),
    'a paid order reads Refunded'  => str_contains($card('stripe'), 'Refunded') && !str_contains($card('stripe'), 'Cancelled'),
];
$failed = 0;
foreach ($checks as $what => $ok) {
    if (!$ok) {
        $failed++;
        echo 'FAIL  ' . $what . "\n";
    }
}
echo $failed === 0 ? 'PASS  ' . count($checks) . " cases\n" : "$failed failed\n";
exit($failed === 0 ? 0 : 1);
