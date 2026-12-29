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

if (!defined('ABS_PATH')) {
    exit('Direct access is not allowed.');
}

define('CAMPUS_VERSION', '1.0.0');
define('CAMPUS_DIR', __DIR__);
// Campus's own folder, also when a child theme is the active one.
define('CAMPUS_URL', osc_base_url() . str_replace(osc_base_path(), '', osc_themes_path()) . 'campus/');

/** The listing members a course card and the page data block read; the API builds no others. `ext` carries the LMS plugin's course facts. */
const CAMPUS_CARD_FIELDS = 'id,title,url,price,category,photos,product,rating,ext';

/**
 * Whether the admin lets reviews carry stars (Settings > Comments); off hides every star the theme draws.
 * Core before 7.1 has no switch and always took a rating.
 */
function campus_ratings_on(): bool
{
    return !function_exists('osc_comment_ratings_enabled') || osc_comment_ratings_enabled();
}

/*
 * Core draws account, login, contact and billing pages inside this header and footer. The head
 * title, description and canonical are left to the theme (printed from the seo route).
 */
osc_add_theme_support('chrome', [
    'header'  => 'common/header.php',
    'footer'  => 'common/footer.php',
    'account' => true,
]);
osc_add_theme_support('head', ['title' => false, 'description' => false, 'canonical' => false, 'hreflang' => false, 'social' => true, 'jsonld' => true]);
// Course photos are 16:9, so these sizes keep that shape for core's srcset.
osc_add_theme_support('image-sizes', ['thumbnail' => '480x270', 'preview' => '960x540', 'normal' => '1600x900']);
// Until the owner builds the main menu it is empty here, so Explore lists the topics that hold a course instead of every category.
osc_add_theme_support('menus', ['main' => ['label' => __('Explore menu', 'campus'), 'depth' => 1, 'default' => []]]);
// This theme places core's guest checkout fields on its checkout page.
osc_add_theme_support('guest-checkout');
// Core pages are styled by css/core-pages.css, so core skips its own sheet.
osc_add_theme_support('core-styles', false);

require_once CAMPUS_DIR . '/inc/url.php';
require_once CAMPUS_DIR . '/inc/api.php';
require_once CAMPUS_DIR . '/inc/text.php';
require_once CAMPUS_DIR . '/inc/account.php';
require_once CAMPUS_DIR . '/inc/learn.php';
require_once CAMPUS_DIR . '/inc/course.php';
require_once CAMPUS_DIR . '/common/card.php';
require_once CAMPUS_DIR . '/sections.php';
require_once CAMPUS_DIR . '/cart/module.php';

if (!OC_ADMIN) {
    osc_add_filter('scripts_defer', static fn () => true);
    osc_add_hook('header', 'campus_enqueue_base', 5);
}
osc_add_filter('user_menu_filter', 'campus_teach_menu_icons', 20);

/**
 * Versioned URL of a theme file: the active child's copy when it has one, else Campus's.
 */
function campus_asset(string $file): string
{
    return osc_asset_url_versioned(osc_current_web_theme_url($file));
}

/**
 * Styles and scripts every page needs. Later templates enqueue their own.
 */
function campus_enqueue_base(): void
{
    osc_enqueue_style('campus-tokens', campus_asset('css/tokens.css'));
    osc_enqueue_style('campus', campus_asset('css/campus.css'));
    // The home page, the catalogue and the course page are the theme's own markup; core's pages need their sheet.
    if (!osc_is_home_page() && !osc_is_search_page() && !osc_is_ad_page()) {
        osc_enqueue_style('campus-core-pages', campus_asset('css/core-pages.css'));
    }
    campus_enqueue_teach_styles();
    osc_register_script('campus-api', campus_asset('js/api.js'));
    osc_enqueue_script('campus-api');
    osc_register_script('campus-core', campus_asset('js/campus-core.js'));
    osc_enqueue_script('campus-core');
    if (campus_is_preview()) {
        osc_register_script('campus-preview', campus_asset('js/campus-preview.js'));
        osc_enqueue_script('campus-preview');
    }
}

/**
 * The page facts a tracking plugin reads from the #campus-page block. Keys set with
 * campus_page_data_set() win over what campus_page_data() works out itself.
 *
 * @return array<string,mixed>
 */
function &campus_page_data_store(): array
{
    static $store = [];

    return $store;
}

/**
 * True when the request was routed to one of the theme's custom routes.
 */
function campus_route_is(string $id): bool
{
    return Params::getParamString('page') === 'custom' && Params::getParamString('route') === $id;
}

/**
 * Set one key of the page data block: page, currency, list, items, search_term or order.
 *
 * @param mixed $value
 */
function campus_page_data_set(string $key, $value): void
{
    $store       = &campus_page_data_store();
    $store[$key] = $value;
}

/**
 * A variant's options as one label, "Red / M". Empty when it has none.
 *
 * @param mixed $options
 */
function campus_option_label($options): string
{
    if (!is_array($options)) {
        return '';
    }

    return implode(' / ', array_filter(array_map('strval', array_values($options)), 'strlen'));
}

/**
 * One tracked item from an API listing. The first variant stands in unless one is given.
 *
 * @param array<string,mixed>      $listing
 * @param array<string,mixed>|null $variant
 *
 * @return array<string,mixed>
 */
function campus_page_item(array $listing, int $index, ?array $variant = null): array
{
    $variants = $listing['product']['variants'] ?? [];
    if ($variant === null && is_array($variants) && isset($variants[0]) && is_array($variants[0])) {
        $variant = $variants[0];
    }
    $price  = is_array($listing['price'] ?? null) ? $listing['price'] : [];
    $amount = $variant['price'] ?? $price['amount'] ?? 0;
    $item   = [
        'item_id'       => (string) (int) ($listing['id'] ?? 0),
        'item_name'     => (string) ($listing['title'] ?? ''),
        'price'         => is_numeric($amount) ? round((float) $amount, 2) : 0.0,
        'currency'      => (string) ($price['currency'] ?? ''),
        'item_category' => is_array($listing['category'] ?? null) ? (string) ($listing['category']['name'] ?? '') : '',
        'index'         => $index,
    ];
    if (is_array($variant) && (int) ($variant['id'] ?? 0) > 0) {
        $item['variant_id'] = (int) $variant['id'];
        $label              = campus_option_label($variant['options'] ?? null);
        if ($label !== '') {
            $item['item_variant'] = $label;
        }
    }

    return $item;
}

/**
 * Items of a list of API listings, numbered from $offset.
 *
 * @param array<int,mixed> $listings
 *
 * @return array<int,array<string,mixed>>
 */
function campus_page_items(array $listings, int $offset = 0): array
{
    $out = [];
    foreach ($listings as $listing) {
        if (is_array($listing)) {
            $out[] = campus_page_item($listing, $offset + count($out));
        }
    }

    return $out;
}

/**
 * The order just placed, for the purchase event: only for the signed-in owner, only on the
 * order page opened with ?placed=1. No names, e-mails or addresses.
 *
 * @return array<string,mixed>|null
 */
function campus_page_order(): ?array
{
    if (!campus_route_is('campus-order') || Params::getParamInt('placed') !== 1 || !osc_is_web_user_logged_in()) {
        return null;
    }
    $id    = Params::getParamInt('id');
    $body  = $id > 0 ? campus_api('account/orders/' . $id) : null;
    $order = is_array($body['data'] ?? null) ? $body['data'] : null;
    if ($order === null || ($order['kind'] ?? 'goods') !== 'goods') {
        return null;
    }
    $num   = static fn ($a): float => is_array($a) && is_numeric($a['amount'] ?? null) ? (float) $a['amount'] : 0.0;
    $items = [];
    $tax   = 0.0;
    $ship  = 0.0;
    $coupon = '';
    foreach ((array) ($order['lines'] ?? []) as $line) {
        if (!is_array($line)) {
            continue;
        }
        switch ($line['kind'] ?? '') {
            case 'item':
                $row = [
                    'item_id'   => (string) (int) ($line['listing']['id'] ?? 0),
                    'item_name' => (string) ($line['title'] ?? ''),
                    'price'     => round($num($line['unit'] ?? null), 2),
                    'quantity'  => (int) ($line['qty'] ?? 1),
                    'currency'  => (string) ($line['unit']['currency'] ?? ''),
                    'index'     => count($items),
                ];
                $label = campus_option_label($line['options'] ?? null);
                if ($label !== '') {
                    $row['item_variant'] = $label;
                }
                $items[] = $row;
                break;
            case 'tax':
                $tax += !empty($line['included']) ? $num($line['unit'] ?? null) : $num($line['amount'] ?? null);
                break;
            case 'shipping':
                $ship += $num($line['amount'] ?? null);
                break;
            case 'discount':
                if ($coupon === '') {
                    $coupon = (string) ($line['title'] ?? '');
                }
                break;
        }
    }

    return [
        'transaction_id' => (string) ($order['number'] ?? $id),
        'value'          => round($num($order['total'] ?? null), 2),
        'tax'            => round($tax, 2),
        'shipping'       => round($ship, 2),
        'coupon'         => $coupon,
        'currency'       => (string) ($order['total']['currency'] ?? ''),
        'items'          => $items,
    ];
}

/**
 * Everything the #campus-page block carries on this request.
 *
 * @return array<string,mixed>
 */
function campus_page_data(): array
{
    $data = campus_page_data_store();
    if (!isset($data['page'])) {
        if (osc_is_home_page()) {
            $data['page'] = 'home';
        } elseif (osc_is_search_page()) {
            $data['page'] = 'search';
        } elseif (osc_is_ad_page()) {
            $data['page'] = 'product';
        } elseif (campus_route_is('campus-checkout')) {
            $data['page'] = 'checkout';
        } elseif (campus_route_is('campus-order')) {
            $data['page'] = 'order';
        } elseif (osc_is_static_page()) {
            $data['page'] = 'page';
        } elseif (osc_is_user_dashboard() || osc_is_current_page('user', '')) {
            $data['page'] = 'account';
        } else {
            $data['page'] = 'page';
        }
    }
    if (!isset($data['currency'])) {
        $data['currency'] = (string) osc_currency();
    }
    if (!isset($data['order']) && $data['page'] === 'order') {
        $order = campus_page_order();
        if ($order !== null) {
            $data['order'] = $order;
        }
    }
    if (!isset($data['items'])) {
        $data['items'] = [];
    }

    return $data;
}

/**
 * Items of one site menu ('main' or 'footer'), each with a label and url. Fetched once per request.
 *
 * @return array<int,array{label:string,url:string}>
 */
function campus_menu(string $id): array
{
    static $menus = null;

    if ($menus === null) {
        $menus = [];
        $body  = campus_api('menus');
        foreach (($body['data'] ?? []) as $menu) {
            if (is_array($menu) && isset($menu['id'], $menu['items']) && is_array($menu['items'])) {
                $menus[(string) $menu['id']] = $menu['items'];
            }
        }
    }

    return $menus[$id] ?? [];
}

/**
 * True when a menu link points at this page, its category, or a category above it.
 * Friendly URLs match by path prefix; plain ?page=search links match by their query.
 */
function campus_menu_current(string $url): bool
{
    static $here = null;

    if ($here === null) {
        $paths = [];
        $ids   = [];
        $uri   = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        $paths[] = '/' . trim($uri, '/');
        if (osc_is_search_page()) {
            $ids = array_map('intval', (array) osc_search_category_id());
        } elseif (osc_is_ad_page()) {
            $ids[] = (int) osc_item_category_id();
        }
        $seen = [];
        foreach ($ids as $id) {
            foreach (Category::getInstance()->toRootTree($id) as $cat) {
                $catId = (int) ($cat['pk_i_id'] ?? 0);
                if ($catId > 0 && !isset($seen[$catId])) {
                    $seen[$catId] = true;
                    $paths[]      = '/' . trim((string) parse_url(osc_search_url(['sCategory' => $catId]), PHP_URL_PATH), '/');
                }
            }
        }
        $here = ['paths' => $paths, 'cats' => $seen];
    }

    $parts = parse_url($url);
    if (!is_array($parts)) {
        return false;
    }
    parse_str((string) ($parts['query'] ?? ''), $query);
    if (isset($query['sCategory']) && is_numeric($query['sCategory'])) {
        return isset($here['cats'][(int) $query['sCategory']]);
    }
    $path = '/' . trim((string) ($parts['path'] ?? ''), '/');
    if ($path === '/' || $path === '/index.php' || $query !== []) {
        return false;
    }
    foreach ($here['paths'] as $current) {
        if ($current === $path || strpos($current . '/', $path . '/') === 0) {
            return true;
        }
    }

    return false;
}

/**
 * The links of the Explore menu and the footer: the site's main menu, or while that is empty the top-level categories that hold a course, fullest first.
 *
 * @return array<int,array{label:string,url:string}>
 */
function campus_explore(): array
{
    $items = campus_menu('main');
    if ($items !== []) {
        return array_values($items);
    }
    return campus_topic_links();
}

/**
 * True while the customiser's preview frame is showing an unsaved draft.
 */
function campus_is_preview(): bool
{
    return function_exists('osc_customiser_preview') && osc_customiser_preview();
}

/**
 * A theme setting, or $default while it is empty. In the customiser preview the drafted value wins.
 */
function campus_setting(string $key, mixed $default = ''): mixed
{
    $value = function_exists('osc_customiser_draft_value') ? osc_customiser_draft_value('campus', $key) : null;
    if ($value === null) {
        $value = osc_get_preference($key, 'campus');
    }

    return $value === null || $value === false || $value === '' ? $default : $value;
}

/**
 * The owner's default scheme for <html data-theme>: '' (follow the system), 'light' or 'dark'.
 */
function campus_scheme(): string
{
    $scheme = (string) campus_setting('scheme', 'system');

    return $scheme === 'light' || $scheme === 'dark' ? $scheme : '';
}

/**
 * URL of an image setting (a media resource id), or '' when it is not set.
 */
function campus_image_url(string $key, string $variant = 'preview'): string
{
    $id = campus_setting($key, '');
    if ($id === '' || !class_exists('mindstellar\\settings\\SettingsImage')) {
        return '';
    }

    return \mindstellar\settings\SettingsImage::url($id, $variant);
}

/**
 * The logo link: the owner's image (with an optional dark one), else the mark and the site name.
 */
function campus_logo(): string
{
    $site = (string) osc_page_title();
    $home = osc_esc_html(campus_home_url());
    $label = osc_esc_html($site);
    $img  = campus_image_url('logo');
    if ($img === '') {
        $mark = '<svg viewBox="0 0 32 32" aria-hidden="true"><rect width="32" height="32" rx="8" fill="var(--brand)"/><path d="M5 24 12.5 12l4.5 7 3-4.5L27 24Z" fill="var(--on-brand)"/><circle cx="22.5" cy="9.5" r="3.2" fill="var(--mark)"/></svg>';

        return '<a class="logo" href="' . $home . '" aria-label="' . $label . '">' . $mark . '<span>' . $label . '</span></a>';
    }
    $dark = campus_image_url('logo_dark');
    $html = '<a class="logo' . ($dark !== '' ? ' has-dark' : '') . '" href="' . $home . '" aria-label="' . $label . '">'
        . '<img class="logo-light" src="' . osc_esc_html($img) . '" height="32" alt="' . $label . '">';
    if ($dark !== '') {
        $html .= '<img class="logo-dark" src="' . osc_esc_html($dark) . '" height="32" alt="">';
    }

    return $html . '</a>';
}

/**
 * The extra <html> attributes: in the customiser preview, the preview class and the scheme values
 * the preview script may apply.
 */
function campus_html_attrs(): string
{
    if (!campus_is_preview()) {
        return '';
    }

    return ' class="is-preview" data-osc-allow-data-theme="' . osc_esc_html('system light dark') . '"';
}

/**
 * An SVG icon from the set in common/icons.php. 20px, or 16px when $small. Arrows get a class that mirrors them on a right-to-left page.
 */
function campus_icon(string $name, bool $small = false): string
{
    $name = preg_replace('/[^a-z0-9-]/', '', $name);
    $flip = $name === 'arrow' || $name === 'chev' ? ' flip' : '';

    return '<svg class="ico' . ($small ? ' sm' : '') . $flip . '" aria-hidden="true"><use href="#i-' . $name . '"/></svg>';
}

/**
 * A price as the API formatted it, in a tabular-number span. Empty when the listing has no price.
 *
 * @param array<string,mixed>|null $price a listing's `price` object
 */
function campus_price(?array $price): string
{
    if ($price === null || !isset($price['formatted'])) {
        return '';
    }

    return '<span class="num">' . osc_esc_html((string) $price['formatted']) . '</span>';
}

/**
 * Format a decimal amount ("1299.00") like the API's price.formatted, for the was-price.
 */
function campus_money(string $amount, ?string $currency): string
{
    $symbol = (string) $currency;
    foreach (osc_get_currencies() as $row) {
        if (strcasecmp((string) ($row['pk_c_code'] ?? ''), (string) $currency) === 0) {
            $symbol = (string) ($row['s_description'] ?? $symbol);
            break;
        }
    }

    return (string) osc_format_price((int) round((float) $amount * 1000000), $symbol);
}

/**
 * Print a widget zone, or nothing when it holds nothing.
 */
function campus_widget_zone(string $location, string $class): void
{
    ob_start();
    osc_show_widgets($location);
    $html = trim((string) ob_get_clean());

    if ($html !== '') {
        echo '<div class="' . osc_esc_html($class) . '">' . $html . '</div>';
    }
}

/**
 * The widget zones the owner can place widgets into.
 */
function campus_widget_locations(): void
{
    osc_add_theme_support('widget_locations', [
        'footer' => [
            'label'       => __('Footer', 'campus'),
            'description' => __('Below the footer links.', 'campus'),
        ],
        'home'   => [
            'label'       => __('Home page sections', 'campus'),
            'description' => __('The sections of the home page, top to bottom.', 'campus'),
        ],
    ]);
}
osc_add_hook('init', 'campus_widget_locations');

/**
 * The owner's settings page (admin only). The front end reads the values through campus_setting().
 */
function campus_register_settings(): void
{
    if (!defined('OC_ADMIN') || OC_ADMIN !== true) {
        return;
    }

    (new \mindstellar\admin\ui\FormSpec('campus'))
        ->title(__('Campus', 'campus'))
        ->menu('appearance')
        ->group(__('Look', 'campus'))
        ->select(
            'scheme',
            __('Colour scheme', 'campus'),
            [
                'system' => __('Follow the visitor\'s device', 'campus'),
                'light'  => __('Light', 'campus'),
                'dark'   => __('Dark', 'campus'),
            ],
            __('Visitors can still switch it with the button in the header.', 'campus')
        )
            ->default('system')
        ->image('logo', __('Logo', 'campus'), __('Shown in the header and footer. Without it the school name is used.', 'campus'))
            ->attrs(['data-surface' => 'light'])
        ->image('logo_dark', __('Logo on dark', 'campus'), __('Optional. Used when the dark scheme is on.', 'campus'))
            ->attrs(['data-surface' => 'dark'])
        ->text(
            'announcement',
            __('Announcement bar', 'campus'),
            __('One short line above the header. Leave empty to hide the bar.', 'campus')
        )
            ->translate()
        ->group(__('Footer', 'campus'))
        ->text('footer_note', __('Footer note', 'campus'), __('A short line about the school, under the logo.', 'campus'))
            ->translate()
        ->register();
}
osc_add_hook('init', 'campus_register_settings');

/**
 * First-run defaults. Never overwrites a value the owner already saved.
 */
function campus_theme_install(): void
{
    if (!osc_get_preference('scheme', 'campus')) {
        osc_set_preference('scheme', 'system', 'campus');
    }
    campus_seed_home_sections();
    osc_set_preference('version', CAMPUS_VERSION, 'campus');
    osc_reset_preferences();
}

/**
 * Runs on first use and after each update; an update also gives a home page with no section the default five.
 */
function campus_check_install(): void
{
    $current = (string) osc_get_preference('version', 'campus');
    if ($current === '' || version_compare($current, CAMPUS_VERSION, '<')) {
        campus_theme_install();
    }
}
campus_check_install();

/**
 * The "Full width" page template: the theme's own page.php without the narrow reading column.
 * The id is shared by our themes, so a page keeps the template when the site changes theme.
 */
function campus_page_templates(): void
{
    if (function_exists('osc_register_page_template')) {
        osc_register_page_template('theme.full_width', array(
            'label'       => __('Full width', 'campus'),
            'description' => __('The page uses the whole width of the content area.', 'campus'),
            'render'      => 'page.php',
        ));
    }
}

osc_add_hook('init', 'campus_page_templates');

/** Whether the current static page uses the Full width template. */
function campus_is_full_width(): bool
{
    if (!osc_is_static_page()) {
        return false;
    }
    $meta = json_decode((string) osc_static_page_field('s_meta'), true);

    return is_array($meta) && ($meta['template'] ?? '') === 'theme.full_width';
}
