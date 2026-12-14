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
 * cart/order.php: the signed-in buyer's page only. A guest's link opens core's own page, so a
 * key on this route reads nothing and a guest is asked to sign in.
 * The return pills, window line, links and core's two blocks, for each state, and on a core without them.
 * Usage:  php tests/order-card.php
 */

declare(strict_types=1);

define('ABS_PATH', '/');
define('CAMPUS_DIR', dirname(__DIR__));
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

function osc_user_login_url(string $back = ''): string
{
    return '/login';
}
function osc_route_url(string $name, array $args = []): string
{
    return '/orders/' . ($args['id'] ?? 0);
}
if (!in_array('--old', $argv, true)) {
    function osc_billing_return_status(int $orderId): void
    {
        echo '<div class="osc-return-status">STATUS' . $orderId . '</div>';
    }
    function osc_billing_return_form(int $orderId): void
    {
        echo '<form class="osc-return" id="osc-return">FORM' . $orderId . '</form>';
    }
}
function osc_billing_orders_url(): string
{
    return '/orders';
}
function osc_is_web_user_logged_in(): bool
{
    return $GLOBALS['testSignedIn'] ?? false;
}
function osc_account_nav(): string
{
    return '<nav class="oe-account-nav"></nav>';
}

function campus_asset(string $file): string
{
    return '/' . $file;
}
function campus_api_failed(bool $mark = false): bool
{
    return false;
}
function campus_api_error(bool $wrap = false): string
{
    return '';
}
function osc_base_url(bool $withIndex = false): string
{
    return $withIndex ? '/index.php' : '/';
}
function osc_csrf_token_form(): string
{
    return '<input type="hidden" name="CSRFName" value="n"><input type="hidden" name="CSRFToken" value="t">';
}
/** Reads of the API, as the page makes them; the test sets what each path answers. */
function campus_api(string $path, array $query = []): ?array
{
    $GLOBALS['testReads'][] = $path . ($path !== 'listings' && $query !== [] ? '?' . http_build_query($query) : '');

    return $GLOBALS['testAnswers'][$path] ?? null;
}
final class Params
{
    public static array $values = [];

    public static function getParamInt(string $name): int
    {
        return (int) (self::$values[$name] ?? 0);
    }

    public static function getParam(string $name): string
    {
        return (string) (self::$values[$name] ?? '');
    }

    public static function getParamString(string $name, bool $xss = true, bool $quotes = true, bool $trim = true): string
    {
        $value = self::$values[$name] ?? '';

        return is_string($value) ? $value : '';
    }
}

require dirname(__DIR__) . '/cart/order-card.php';

$card = static fn (string $gateway): string => campus_order_card(
    ['id' => 7, 'number' => '#7', 'kind' => 'goods', 'status' => 'refunded', 'gateway' => ['id' => $gateway, 'name' => $gateway], 'lines' => []],
    ['variants' => [], 'downloads' => []]
);
/** The order page for a visitor with no account. */
$page = static function (array $params, array $answers): array {
    Params::$values         = $params;
    $GLOBALS['testReads']   = [];
    $GLOBALS['testAnswers'] = $answers;
    http_response_code(200);
    ob_start();
    (static function (): void {
        require CAMPUS_DIR . '/cart/order.php';
    })();

    return [(string) ob_get_clean(), http_response_code(), $GLOBALS['testReads']];
};
$order = ['id' => 7, 'number' => '#7', 'kind' => 'goods', 'status' => 'pending', 'gateway' => ['id' => 'stripe', 'name' => 'Card'], 'can_pay' => true, 'can_cancel' => true, 'lines' => [
    ['kind' => 'item', 'title' => 'Mug', 'qty' => 1, 'listing' => ['id' => 4], 'amount' => ['formatted' => '10']],
]];
$GLOBALS['testSignedIn'] = true;
[$mine, $mineStatus, $mineReads] = $page(['id' => 7, 'placed' => 1], ['account/orders/7' => ['data' => $order]]);
[$missing, $missingStatus]       = $page(['id' => 99], []);
// A key on the link changes nothing for a signed-in buyer: the order still comes from the account route.
[, , $keyedReads] = $page(['id' => 7, 'key' => 'abc.def'], ['account/orders/7' => ['data' => $order]]);
$GLOBALS['testSignedIn'] = false;
[$bare, , $bareReads]    = $page(['id' => 7], ['account/orders/7' => ['data' => $order]]);
[$keyed, , $keyedGuestReads] = $page(['id' => 7, 'key' => 'abc.def'], ['guest/orders/7' => ['data' => $order]]);
$day  = 86400;
$when = static fn (int $offset): string => gmdate('Y-m-d\\TH:i:s\\Z', time() + $offset);
$base = ['id' => 7, 'number' => '#7', 'kind' => 'goods', 'status' => 'delivered', 'gateway' => ['id' => 'stripe', 'name' => 'Card'], 'paid_at' => '2026-12-01', 'lines' => [], 'return_policy' => ['allowed' => false, 'until' => null, 'lines' => []], 'returns' => []];
$ask   = ['return_policy' => ['allowed' => true, 'until' => $when(5 * $day), 'lines' => [['line_id' => 1, 'title' => 'Book', 'qty' => 1]]]] + $base;
$ret   = static fn (string $state): array => ['n' => 1, 'state' => $state, 'lines' => []];
$extras = ['variants' => [], 'downloads' => []];
$draw   = static function (array $order, array $opts = [], array $get = []) use ($extras): string {
    Params::$values = $get;

    return campus_order_card($order, $extras, $opts);
};
$asked    = $draw(['returns' => [$ret('requested')]] + $base);
$accepted = $draw(['returns' => [$ret('accepted')]] + $base);
$refused  = $draw(['returns' => [$ret('refused')]] + $base);
$refunded = $draw(['returns' => [$ret('refunded')]] + $base);
$closed   = $draw(['return_policy' => ['allowed' => false, 'until' => $when(-3 * $day), 'lines' => []]] + $base);
$askedCard = $draw($ask);
$formCard  = $draw($ask, [], ['return' => '1']);
$listCard  = $draw($ask, ['link' => true], ['return' => '1']);
$noAsk     = $draw($base);
$notAllowed = $draw(['return_policy' => ['allowed' => false, 'until' => $when(5 * $day), 'lines' => []]] + $base);
$withdrawnOnly = $draw(['returns' => [$ret('withdrawn')]] + $ask);
$refusedAsk  = $draw(['returns' => [$ret('refused')]] + $ask);
$refundedAsk = $draw(['returns' => [['refund' => ['number' => 'CN-9']] + $ret('refunded')], 'documents' => [['type' => 'credit_note', 'number' => 'CN-9', 'url' => '/cn/9', 'total' => ['formatted' => '10']], ['type' => 'credit_note', 'number' => 'CN-8', 'url' => '/cn/8', 'total' => ['formatted' => '5']]]] + $ask);
$courseOrder = $draw(['kind' => 'credits'] + $ask);
$hasHelpers = function_exists('osc_billing_return_status');
$checks = $hasHelpers ? [
    'ask: the first action is Ask to return, a link to the order page with return=1' => (bool) preg_match('#<div class="order-a">\s*<a class="btn btn-primary" href="/orders/7\?return=1\#osc-return">Ask to return</a>#', $askedCard),
    'ask: the window line names the last day' => str_contains($askedCard, 'You can ask to return items until '),
    'ask: Get help stays' => str_contains($askedCard, '>Get help</a>'),
    'ask: no status block and no form yet' => !str_contains($askedCard, 'osc-return-status') && !str_contains($askedCard, 'id="osc-return"'),
    'form: core\'s form comes after the actions and the action row is hidden' => str_contains($formCard, '<div class="order-a" hidden>') && strpos($formCard, 'id="osc-return"') > strpos($formCard, 'order-a'),
    'form: the window line gives way to the form' => !str_contains($formCard, 'You can ask to return items until'),
    'list: the orders list shows the link and no form or status block' => str_contains($listCard, 'Ask to return') && !str_contains($listCard, 'id="osc-return"') && !str_contains($listCard, 'class="osc-return-status"'),
    'asked: pill and core\'s status block, no Ask to return' => str_contains($asked, 'Return asked') && str_contains($asked, 'class="osc-return-status"') && !str_contains($asked, 'Ask to return'),
    'accepted: pill reads Return accepted' => str_contains($accepted, 'Return accepted') && !str_contains($accepted, 'Return asked'),
    'refused: status block, no pill, no Ask to return' => str_contains($refused, 'osc-return-status') && !str_contains($refused, 'Return asked') && !str_contains($refused, 'Return accepted') && !str_contains($refused, 'Ask to return'),
    'refunded: Partly refunded pill beside Paid' => str_contains($refunded, 'Partly refunded') && str_contains($refunded, 'data-status-pill'),
    'a fully refunded order reads Refunded only' => !str_contains($draw(['status' => 'refunded', 'returns' => [$ret('refunded')]] + $base), 'Partly refunded'),
    'closed: the window line says it closed' => str_contains($closed, 'Returns for this order closed on ') && !str_contains($closed, 'Ask to return'),
    'closed: no line while a return is open' => !str_contains($asked, 'Returns for this order closed on'),
    'window still open but not allowed: no Ask to return, no closed line' => !str_contains($notAllowed, 'Ask to return') && !str_contains($notAllowed, 'closed on'),
    'returns off: the help link and nothing else' => str_contains($noAsk, '>Get help</a>') && !str_contains($noAsk, 'ret-window') && !str_contains($noAsk, 'osc-return-status') && !str_contains($noAsk, 'Ask to return'),
    'refused while core allows another: Ask to return and the window line show, beside the status block' => str_contains($refusedAsk, '>Ask to return</a>') && str_contains($refusedAsk, 'You can ask to return items until') && str_contains($refusedAsk, 'osc-return-status'),
    'refunded while core allows another: Ask to return shows too' => str_contains($refundedAsk, '>Ask to return</a>') && str_contains($refundedAsk, 'You can ask to return items until'),
    'the refunded return\'s credit note is left to core\'s block, another note still shows' => !str_contains($refundedAsk, 'Credit note CN-9') && str_contains($refundedAsk, 'Credit note CN-8'),
    'a withdrawn return counts for nothing' => !str_contains($withdrawnOnly, 'Return asked') && str_contains($withdrawnOnly, 'Ask to return'),
    'an account link carries no key' => !str_contains($askedCard, 'key='),
    'a credits order has no returns' => !str_contains($courseOrder, 'Ask to return') && !str_contains($courseOrder, 'ret-window'),
] : [
    'old core: no Ask to return, no window line, no blocks' => !str_contains($askedCard, 'Ask to return') && !str_contains($askedCard, 'ret-window') && !str_contains($formCard, 'osc-return') && !str_contains($asked, 'osc-return-status'),
    'old core: a delivered order keeps Get help' => str_contains($askedCard, '>Get help</a>') && !str_contains($asked, 'Return asked'),
];
$checks += [
    'a free order reads Cancelled' => str_contains($card('none'), 'Cancelled') && !str_contains($card('none'), 'Refunded'),
    'a paid order reads Refunded'  => str_contains($card('stripe'), 'Refunded') && !str_contains($card('stripe'), 'Cancelled'),
    'the signed-in page reads the account route only' => $mineReads[0] === 'account/orders/7' && !preg_grep('#guest#', $mineReads) && $keyedReads[0] === 'account/orders/7' && !preg_grep('#guest#', $keyedReads),
    'the card is drawn, with Pay now and Cancel' => str_contains($mine, 'data-pay-order="7"') && str_contains($mine, 'data-cancel-order="7"'),
    'the wrapper carries core\'s script words and no guest key' => (bool) preg_match('#<div data-orders data-t-cancelled="Cancelled" data-t-cancel-ok="Order cancelled" data-t-cancel-no="[^"]+" data-t-pay-no="[^"]+">#', $mine) && !str_contains($mine, 'data-guest-key'),
    'no guest form and no guest branch on the page' => !str_contains($mine, 'data-guest-post') && !str_contains($mine, 'gorder') && !str_contains($mine, 'This link no longer works'),
    'the page loads the orders script' => str_contains($mine, 'js/campus-orders.js'),
    'the thank-you line shows after placing' => str_contains($mine, 'acct-thanks'),
    'a missing order is a 404 with a way back' => $missingStatus === 404 && str_contains($missing, 'Order not found'),
    'a guest, with or without a key, is asked to sign in and nothing is read' => str_contains($bare, 'Sign in to see your order.') && $bareReads === [] && str_contains($keyed, 'Sign in to see your order.') && $keyedGuestReads === [] && !str_contains($keyed, 'data-order='),
];
$failed = 0;
foreach ($checks as $what => $ok) {
    if (!$ok) {
        $failed++;
        echo 'FAIL  ' . $what . "\n";
    }
}
echo $failed === 0 ? 'PASS  ' . count($checks) . ($hasHelpers ? '' : ' (old core)') . " cases\n" : "$failed failed\n";
if ($hasHelpers) {
    passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' --old', $oldCode);
    $failed += (int) $oldCode;
}
exit($failed === 0 ? 0 : 1);
