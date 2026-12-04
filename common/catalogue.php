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

if (!function_exists('campus_catalogue_state')) {
    /**
     * Products on one page of results: core's setting, so page numbers line up with core's own.
     */
    function campus_per_page(): int
    {
        return max(4, min(48, (int) osc_default_results_per_page_at_search()));
    }

    /**
     * Include a partial from common/ with its variables in scope.
     *
     * @param array<string,mixed> $vars
     */
    function campus_partial(string $file, array $vars): void
    {
        extract($vars, EXTR_SKIP);
        include CAMPUS_DIR . '/common/' . $file;
    }

    /**
     * The visitor's choices, read from core's search parameters and cast. Every value is a
     * string, an integer or one of a fixed list; nothing is printed raw.
     *
     * @return array{slug:string,q:string,price:string,sort:string,page:int}
     */
    function campus_catalogue_state(): array
    {
        $slug = Params::getParamString('sCategory');
        if ($slug !== '') {
            $parts = array_values(array_filter(explode('/', trim(explode(',', $slug)[0], '/'))));
            $slug  = $parts !== [] ? (string) end($parts) : '';
        }

        $order = Params::getParamString('sOrder');
        $dir   = strtolower(Params::getParamString('iOrderType')) === 'asc' ? 'asc' : 'desc';
        $sort  = '';
        if ($order === 'i_price') {
            $sort = $dir === 'asc' ? 'price_asc' : 'price_desc';
        } elseif ($order === 'dt_pub_date') {
            $sort = 'new';
        }

        $price = Params::getParamString('price');

        return [
            'slug'  => preg_match('/^[A-Za-z0-9._~-]{1,100}$/', $slug) === 1 ? $slug : '',
            'q'     => mb_substr(trim(Params::getParamString('sPattern')), 0, 100),
            'price' => in_array($price, ['free', 'paid'], true) ? $price : '',
            'sort'  => $sort,
            'page'  => max(1, min(10000, Params::getParamInt('iPage'))),
        ];
    }

    /**
     * The free listings of a price-sorted answer, cut to one results page.
     *
     * @param array<string,mixed> $res
     *
     * @return array<string,mixed>
     */
    function campus_catalogue_free(array $res, int $page): array
    {
        $free = array_values(array_filter((array) ($res['data'] ?? []), static fn ($l): bool => is_array($l)
            && is_numeric($l['price']['amount'] ?? null) && (float) $l['price']['amount'] === 0.0));
        $per  = campus_per_page();

        return [
            'data' => array_slice($free, ($page - 1) * $per, $per),
            'meta' => ['total' => count($free), 'pages' => max(1, (int) ceil(count($free) / $per))],
        ];
    }

    /**
     * Find a category by slug or id in the tree. Returns the category and its parents, top first.
     *
     * @param array<int,mixed> $tree
     * @param array<int,mixed> $trail
     *
     * @return array{cat:array<string,mixed>,trail:array<int,mixed>}|null
     */
    function campus_category_find(array $tree, string $needle, array $trail = []): ?array
    {
        foreach ($tree as $cat) {
            if (!is_array($cat)) {
                continue;
            }
            if ((string) ($cat['slug'] ?? '') === $needle || (string) ($cat['id'] ?? '') === $needle) {
                return ['cat' => $cat, 'trail' => $trail];
            }
            $found = campus_category_find((array) ($cat['children'] ?? []), $needle, array_merge($trail, [$cat]));
            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }

    /**
     * The URL of a results page for a state, with $change applied. Page 1 carries no iPage.
     *
     * @param array<string,mixed> $state
     * @param array<string,mixed> $change
     */
    function campus_catalogue_url(array $state, array $change = []): string
    {
        $s = array_merge($state, $change);
        if (!array_key_exists('page', $change)) {
            $s['page'] = 1;
        }

        $args = [];
        if ($s['slug'] !== '') {
            $args['sCategory'] = $s['slug'];
        }
        if ($s['q'] !== '') {
            $args['sPattern'] = $s['q'];
        }
        if ($s['price'] !== '') {
            $args['price'] = $s['price'];
        }
        if ($s['sort'] === 'price_asc') {
            $args['sOrder']     = 'i_price';
            $args['iOrderType'] = 'asc';
        } elseif ($s['sort'] === 'price_desc') {
            $args['sOrder']     = 'i_price';
            $args['iOrderType'] = 'desc';
        } elseif ($s['sort'] === 'new') {
            $args['sOrder']     = 'dt_pub_date';
            $args['iOrderType'] = 'desc';
        }
        if ((int) $s['page'] > 1) {
            $args['iPage'] = (int) $s['page'];
        }

        return $args === [] ? osc_search_url() : osc_search_url($args);
    }

    /**
     * The API query for a state. Free is price 0; paid is one whole currency unit and up.
     *
     * @param array<string,mixed> $state
     *
     * @return array<string,mixed>
     */
    function campus_catalogue_query(array $state): array
    {
        $query = [
            'limit'   => campus_per_page(),
            'page'    => $state['page'],
            'count'   => 'true',
            'include' => 'rating',
            'fields'  => CAMPUS_CARD_FIELDS,
        ];
        if ($state['slug'] !== '') {
            $query['category'] = $state['slug'];
        }
        if ($state['q'] !== '') {
            $query['q'] = $state['q'];
        }
        if ($state['price'] === 'free') {
            // Core reads price_max=0 as no limit, so take the cheapest 50 and keep the free ones.
            return array_merge($query, ['limit' => 50, 'page' => 1, 'sort' => 'price', 'order' => 'asc']);
        } elseif ($state['price'] === 'paid') {
            // Core takes price_min in whole units, so a course under 1 is left out of Paid.
            $query['price_min'] = 1;
        }
        if ($state['sort'] === 'price_asc' || $state['sort'] === 'price_desc') {
            $query['sort']  = 'price';
            $query['order'] = $state['sort'] === 'price_asc' ? 'asc' : 'desc';
        } elseif ($state['sort'] === 'new' || $state['q'] === '') {
            $query['sort']  = 'created';
            $query['order'] = 'desc';
        } else {
            $query['sort'] = 'relevance';
        }

        return $query;
    }
}
