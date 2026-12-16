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

require_once CAMPUS_DIR . '/common/jsonld.php';

if (!function_exists('campus_seo_context')) {
    /**
     * Which seo route the current page maps to: [for, id, q]. 'for' is '' for pages without one.
     *
     * @return array{0:string,1:string,2:string}
     */
    function campus_seo_context(): array
    {
        if (osc_is_ad_page()) {
            return ['listing', (string) (int) osc_item_id(), ''];
        }
        if (osc_is_static_page()) {
            return ['page', (string) (int) osc_static_page_id(), ''];
        }
        if (osc_is_search_page()) {
            $catalogue = CAMPUS_DIR . '/common/catalogue.php';
            if (is_file($catalogue)) {
                require_once $catalogue;
            }
            if (!function_exists('campus_catalogue_state')) {
                return ['search', '', (string) osc_search_pattern()];
            }
            $state = campus_catalogue_state();
            if ($state['slug'] !== '' && $state['q'] === '') {
                return ['category', $state['slug'], ''];
            }

            return ['search', '', $state['q']];
        }
        if (osc_is_home_page()) {
            return ['home', '', ''];
        }

        return ['', '', ''];
    }

    /**
     * Print a <meta> or <link> tag; skipped when the value is empty.
     *
     * @param array<string,string> $attrs
     */
    function campus_head_tag(string $tag, array $attrs): void
    {
        foreach ($attrs as $value) {
            if ($value === '') {
                return;
            }
        }
        $html = '';
        foreach ($attrs as $name => $value) {
            $html .= ' ' . $name . '="' . osc_esc_html($value) . '"';
        }
        echo '<' . $tag . $html . '>' . PHP_EOL;
    }

    /**
     * Plain text of an HTML description, cut at 300 characters.
     */
    function campus_plain(string $html): string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

        return mb_strlen($text, 'UTF-8') > 300 ? mb_substr($text, 0, 299, 'UTF-8') . '…' : $text;
    }
}

[$campus_for, $campus_seo_id, $campus_seo_q] = campus_seo_context();
$campus_site = (string) osc_page_title();
$campus_seo  = null;
if ($campus_for !== '') {
    $campus_seo = campus_api('seo', array_filter(['for' => $campus_for, 'id' => $campus_seo_id, 'q' => $campus_seo_q], static fn ($v): bool => $v !== ''));
    $campus_seo = is_array($campus_seo['data'] ?? null) ? $campus_seo['data'] : null;
}
$campus_missing = http_response_code() === 404 || osc_is_404();

if ($campus_seo === null) {
    // Pages the seo route does not cover (account, login, contact, errors): core's title, never indexed.
    $campus_title = (string) meta_title();
    if ($campus_missing) {
        $campus_title = sprintf(__('Page not found - %s', 'campus'), $campus_site);
    }
    echo '<title>' . osc_esc_html($campus_title !== '' ? $campus_title : $campus_site) . '</title>' . PHP_EOL;
    echo '<meta name="robots" content="noindex, follow">' . PHP_EOL;

    return;
}

$campus_og = is_array($campus_seo['og'] ?? null) ? $campus_seo['og'] : [];

echo '<title>' . osc_esc_html($campus_missing ? sprintf(__('Page not found - %s', 'campus'), $campus_site) : (string) ($campus_seo['title'] ?? $campus_site)) . '</title>' . PHP_EOL;
campus_head_tag('meta', ['name' => 'description', 'content' => campus_plain((string) ($campus_seo['description'] ?? ''))]);
campus_head_tag('link', ['rel' => 'canonical', 'href' => (string) ($campus_seo['canonical'] ?? '')]);
campus_head_tag('meta', ['name' => 'robots', 'content' => $campus_missing ? 'noindex, follow' : (string) ($campus_seo['robots'] ?? '')]);
foreach ((array) ($campus_seo['hreflang'] ?? []) as $campus_alt) {
    if (is_array($campus_alt)) {
        campus_head_tag('link', ['rel' => 'alternate', 'hreflang' => str_replace('_', '-', (string) ($campus_alt['locale'] ?? '')), 'href' => (string) ($campus_alt['url'] ?? '')]);
    }
}

campus_head_tag('meta', ['property' => 'og:type', 'content' => (string) ($campus_og['type'] ?? 'website')]);
campus_head_tag('meta', ['property' => 'og:title', 'content' => (string) ($campus_og['title'] ?? '')]);
campus_head_tag('meta', ['property' => 'og:description', 'content' => campus_plain((string) ($campus_og['description'] ?? ''))]);
campus_head_tag('meta', ['property' => 'og:url', 'content' => (string) ($campus_og['url'] ?? '')]);
campus_head_tag('meta', ['property' => 'og:site_name', 'content' => (string) ($campus_og['site_name'] ?? $campus_site)]);
campus_head_tag('meta', ['property' => 'og:locale', 'content' => (string) ($campus_og['locale'] ?? '')]);
campus_head_tag('meta', ['property' => 'og:image', 'content' => (string) ($campus_og['image'] ?? '')]);
campus_head_tag('meta', ['name' => 'twitter:card', 'content' => !empty($campus_og['image']) ? 'summary_large_image' : 'summary']);

if ($campus_missing) {
    return;
}

$campus_crumbs = campus_jsonld_breadcrumbs((array) ($campus_seo['breadcrumbs'] ?? []));

if ($campus_for === 'home') {
    $campus_org = ['@type' => 'Organization', 'name' => $campus_site, 'url' => osc_base_url()];
    $campus_img = (string) ($campus_og['image'] ?? '');
    if ($campus_img !== '') {
        $campus_org['logo'] = $campus_img;
    }
    campus_jsonld($campus_org);
    campus_jsonld([
        '@type'           => 'WebSite',
        'name'            => $campus_site,
        'url'             => osc_base_url(),
        'potentialAction' => [
            '@type'       => 'SearchAction',
            'target'      => ['@type' => 'EntryPoint', 'urlTemplate' => str_replace('SEARCHTERM', '{search_term_string}', osc_search_url(['sPattern' => 'SEARCHTERM']))],
            'query-input' => 'required name=search_term_string',
        ],
    ]);
} elseif ($campus_for === 'listing') {
    $campus_res = $GLOBALS['campus_listing'] ?? null;
    if (!is_array($campus_res)) {
        $campus_body = campus_api('listings/' . (int) $campus_seo_id);
        $campus_res  = is_array($campus_body['data'] ?? null) ? $campus_body['data'] : null;
    }
    if ($campus_res !== null) {
        $campus_photos = array_values(array_filter((array) ($campus_res['photos'] ?? []), 'is_array'));
        $campus_vars   = (array) ($campus_res['product']['variants'] ?? []);
        $campus_var    = isset($campus_vars[0]) && is_array($campus_vars[0]) ? $campus_vars[0] : [];
        $campus_price  = is_array($campus_res['price'] ?? null) ? $campus_res['price'] : null;
        $campus_prod   = [
            '@type'       => 'Product',
            'name'        => (string) ($campus_res['title'] ?? ''),
            'description' => campus_plain((string) ($campus_res['description'] ?? '')),
            'url'         => (string) ($campus_res['url'] ?? ''),
        ];
        if ($campus_photos !== []) {
            $campus_prod['image'] = array_values(array_filter(array_map(static fn (array $p): string => (string) ($p['normal'] ?? $p['original'] ?? ''), $campus_photos)));
        }
        if (!empty($campus_var['sku'])) {
            $campus_prod['sku'] = (string) $campus_var['sku'];
        }
        if ($campus_price !== null && isset($campus_price['amount'])) {
            $campus_prod['offers'] = [
                '@type'         => 'Offer',
                'price'         => (string) $campus_price['amount'],
                'priceCurrency' => (string) ($campus_price['currency'] ?? ''),
                'availability'  => ($campus_var['in_stock'] ?? true) === false ? 'https://schema.org/OutOfStock' : 'https://schema.org/InStock',
                'url'           => (string) ($campus_res['url'] ?? ''),
            ];
        }
        campus_jsonld($campus_prod);
    }
} elseif ($campus_for === 'category') {
    $campus_want = ['category' => $campus_seo_id, 'sort' => 'created', 'order' => 'desc', 'limit' => function_exists('campus_per_page') ? campus_per_page() : 24];
    [$campus_had, $campus_list] = $GLOBALS['campus_catalogue'] ?? [null, null];
    if (is_array($campus_had)) {
        unset($campus_had['count'], $campus_had['include'], $campus_had['fields']);
        if ((int) ($campus_had['page'] ?? 1) === 1) {
            unset($campus_had['page']);
        }
        ksort($campus_had);
        ksort($campus_want);
    }
    if ($campus_had !== $campus_want) {
        $campus_list = campus_api('listings', $campus_want);
    }
    $campus_els  = [];
    foreach (array_values(array_filter((array) ($campus_list['data'] ?? []), 'is_array')) as $campus_i => $campus_row) {
        $campus_els[] = ['@type' => 'ListItem', 'position' => $campus_i + 1, 'url' => (string) ($campus_row['url'] ?? ''), 'name' => (string) ($campus_row['title'] ?? '')];
    }
    if ($campus_els !== []) {
        campus_jsonld(['@type' => 'ItemList', 'itemListElement' => $campus_els]);
    }
}

if ($campus_crumbs !== null && in_array($campus_for, ['listing', 'category', 'page'], true)) {
    campus_jsonld($campus_crumbs);
}
