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

echo '<title>' . osc_esc_html($campus_missing ? sprintf(__('Page not found - %s', 'campus'), $campus_site) : (string) ($campus_seo['title'] ?? $campus_site)) . '</title>' . PHP_EOL;
campus_head_tag('meta', ['name' => 'description', 'content' => campus_plain((string) ($campus_seo['description'] ?? ''))]);
campus_head_tag('link', ['rel' => 'canonical', 'href' => (string) ($campus_seo['canonical'] ?? '')]);
campus_head_tag('meta', ['name' => 'robots', 'content' => $campus_missing ? 'noindex, follow' : (string) ($campus_seo['robots'] ?? '')]);
foreach ((array) ($campus_seo['hreflang'] ?? []) as $campus_alt) {
    if (is_array($campus_alt)) {
        campus_head_tag('link', ['rel' => 'alternate', 'hreflang' => str_replace('_', '-', (string) ($campus_alt['locale'] ?? '')), 'href' => (string) ($campus_alt['url'] ?? '')]);
    }
}
