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
 * cart/checkout.php: the form posts, so with scripts off the address and token never land in a
 * URL, and Place order starts disabled until the checkout script enables it.
 * Usage:  php tests/checkout.php
 */

declare(strict_types=1);

define('ABS_PATH', '/');
define('CAMPUS_DIR', dirname(__DIR__));
require_once __DIR__ . '/lib/stubs.php';

function osc_is_web_user_logged_in(): bool
{
    return true;
}
function campus_api(string $path, array $query = []): ?array
{
    return ['data' => ['location' => ['country' => ['code' => 'US', 'name' => 'United States']]]];
}
function osc_get_countries(): array
{
    return [['pk_c_code' => 'US', 's_name' => 'United States']];
}
function campus_asset(string $file): string
{
    return '/' . $file;
}
function campus_order_placed_url(int $id): string
{
    return '/order?id=' . $id;
}
function osc_billing_orders_url(): string
{
    return '/orders';
}
function osc_base_url(bool $withIndex = false): string
{
    return 'http://school.test/';
}
function osc_logged_user_email(): string
{
    return 'a@b.test';
}
function osc_address_picker(...$args): string
{
    return '';
}
function osc_address_form_script(...$args): string
{
    return '';
}
function osc_address_save_field(...$args): string
{
    return '';
}

ob_start();
(static function (): void {
    require CAMPUS_DIR . '/cart/checkout.php';
})();
$html = (string) ob_get_clean();

preg_match('#<form class="co"[^>]*>#', $html, $form);
preg_match('#<button[^>]*data-place[^>]*>#', $html, $place);
$checks = [
    'the checkout form posts'        => isset($form[0]) && str_contains($form[0], 'method="post"'),
    'Place order starts disabled'    => isset($place[0]) && preg_match('#\sdisabled[\s>]#', $place[0]) === 1,
    'the payment step has its own line for an order that costs nothing' => preg_match('#data-step="payment".*<p[^>]*data-free-pay role="status"></p>#s', $html) === 1,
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
