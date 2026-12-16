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

require_once CAMPUS_DIR . '/common/catalogue.php';

$campus_state = campus_catalogue_state();

$campus_tree  = campus_api('categories', ['tree' => 'true']);
$campus_roots = array_values(array_filter((array) ($campus_tree['data'] ?? []), 'is_array'));
$campus_found = $campus_state['slug'] !== '' ? campus_category_find($campus_roots, $campus_state['slug']) : null;
$campus_cat   = $campus_found['cat'] ?? null;
$campus_trail = $campus_found['trail'] ?? [];
$campus_state['slug'] = $campus_cat !== null ? (string) $campus_cat['slug'] : '';

$campus_query = campus_catalogue_query($campus_state);
$campus_res   = campus_api('listings', $campus_query);
if ($campus_state['price'] === 'free' && $campus_res !== null) {
    $campus_res = campus_catalogue_free($campus_res, $campus_state['page']);
}
// The head reuses this list for its ItemList when it asks for the same page.
$GLOBALS['campus_catalogue'] = [$campus_query, $campus_res];
$campus_items   = array_values(array_filter((array) ($campus_res['data'] ?? []), 'is_array'));
$campus_total   = (int) ($campus_res['meta']['total'] ?? count($campus_items));
$campus_pages   = max(1, (int) ($campus_res['meta']['pages'] ?? (int) ceil($campus_total / campus_per_page())));
$campus_page_no = $campus_state['page'];

$campus_filtered = $campus_state['price'] !== '' || $campus_state['q'] !== '' || $campus_cat !== null;
$campus_shop_empty = $campus_res !== null && $campus_total === 0 && !$campus_filtered && $campus_state['page'] === 1;
$campus_title    = $campus_cat !== null ? (string) $campus_cat['name'] : ($campus_state['q'] !== '' ? sprintf(__('Results for “%s”', 'campus'), $campus_state['q']) : __('All courses', 'campus'));

// Topic chips: the children of this category (or of its parent, when it has none), else the top level.
$campus_parent = $campus_cat !== null && ((array) ($campus_cat['children'] ?? [])) === [] ? ($campus_trail !== [] ? end($campus_trail) : null) : $campus_cat;
$campus_kids   = $campus_parent !== null ? (array) ($campus_parent['children'] ?? []) : $campus_roots;
$campus_chips  = [];
if ($campus_kids !== []) {
    $campus_chips[] = [__('All', 'campus'), campus_catalogue_url($campus_state, ['slug' => $campus_parent !== null ? (string) $campus_parent['slug'] : '']), null, $campus_parent !== null ? (string) ($campus_cat['slug'] ?? '') === (string) $campus_parent['slug'] : $campus_cat === null];
    foreach ($campus_kids as $campus_k) {
        if (is_array($campus_k)) {
            $campus_chips[] = [(string) ($campus_k['name'] ?? ''), campus_catalogue_url($campus_state, ['slug' => (string) ($campus_k['slug'] ?? '')]), (int) ($campus_k['listings_count'] ?? 0), $campus_cat !== null && (string) ($campus_k['slug'] ?? '') === $campus_state['slug']];
        }
    }
}

campus_page_data_set('page', $campus_cat !== null && $campus_state['q'] === '' ? 'category' : 'search');
campus_page_data_set('list', ['id' => $campus_state['slug'] !== '' ? $campus_state['slug'] : 'all', 'name' => $campus_title]);
campus_page_data_set('items', campus_page_items($campus_items, ($campus_page_no - 1) * campus_per_page()));
if ($campus_state['q'] !== '') {
    campus_page_data_set('search_term', $campus_state['q']);
}

osc_enqueue_style('campus-catalogue', campus_asset('css/catalogue.css'));
osc_register_script('campus-catalogue', campus_asset('js/campus-catalogue.js'));
osc_enqueue_script('campus-catalogue');

osc_current_web_theme_path('common/header.php');

$campus_ctx = [
    'campus_state' => $campus_state,
    'campus_pages' => $campus_pages,
    'campus_chips' => $campus_chips,
];

$campus_sorts = [
    ''           => __('Recommended', 'campus'),
    'new'        => __('Newest', 'campus'),
    'price_asc'  => __('Price: low to high', 'campus'),
    'price_desc' => __('Price: high to low', 'campus'),
];
?>
<div class="wrap catalogue">
    <nav class="crumbs" aria-label="<?php echo osc_esc_html(__('Breadcrumb', 'campus')); ?>">
        <a href="<?php echo osc_esc_html(campus_home_url()); ?>"><?php _e('Home', 'campus'); ?></a>
        <?php foreach ($campus_trail as $campus_t) { ?>
            <span aria-hidden="true">/</span><a href="<?php echo osc_esc_html(osc_search_url(['sCategory' => (string) $campus_t['slug']])); ?>"><?php echo osc_esc_html((string) $campus_t['name']); ?></a>
        <?php } ?>
        <span aria-hidden="true">/</span><span aria-current="page"><?php echo osc_esc_html($campus_title); ?></span>
    </nav>
    <?php if ($campus_shop_empty) { ?>
        <h1><?php echo osc_esc_html($campus_title); ?></h1>
        <div class="cat-empty"><?php campus_partial('empty.php', []); ?></div>
    <?php } else { ?>
        <div class="cat-head">
            <h1><?php echo osc_esc_html($campus_title); ?></h1>
            <p class="num"><?php echo osc_esc_html(sprintf(_n('%d course', '%d courses', $campus_total, 'campus'), $campus_total)); ?></p>
        </div>
        <?php campus_partial('chips.php', $campus_ctx); ?>
        <div class="toolbar">
            <?php campus_partial('filters.php', $campus_ctx); ?>
            <label class="sr" for="campus-sort"><?php _e('Sort', 'campus'); ?></label>
            <select class="sort" id="campus-sort" data-sort>
                <?php foreach ($campus_sorts as $campus_key => $campus_label) { ?>
                    <option value="<?php echo osc_esc_html(campus_catalogue_url($campus_state, ['sort' => $campus_key])); ?>"<?php echo $campus_key === $campus_state['sort'] ? ' selected' : ''; ?>><?php echo osc_esc_html($campus_label); ?></option>
                <?php } ?>
            </select>
        </div>
        <?php if ($campus_items === [] && campus_api_failed()) {
            echo campus_api_error();
        } elseif ($campus_items === []) {
            campus_partial('empty-line.php', ['campus_state' => $campus_state, 'campus_cat' => $campus_cat]);
        } else { ?>
            <div class="grid">
                <?php foreach ($campus_items as $campus_i => $campus_item) {
                    echo campus_card($campus_item, ['eager' => $campus_i < 4]);
                } ?>
            </div>
            <?php campus_partial('pagination.php', $campus_ctx); ?>
        <?php } ?>
    <?php } ?>
</div>
<?php osc_current_web_theme_path('common/footer.php'); ?>
