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

$campus_id      = (int) osc_item_id();
$campus_res     = $campus_id > 0 ? campus_api('listings/' . $campus_id, ['include' => 'custom_fields,rating', 'fields' => CAMPUS_CARD_FIELDS . ',description,custom_fields,seller,updated_at']) : null;
$campus_listing = is_array($campus_res['data'] ?? null) ? $campus_res['data'] : null;

if ($campus_listing === null) {
    http_response_code(404);
    osc_current_web_theme_path('404.php');

    return;
}

require_once CAMPUS_DIR . '/common/stars.php';

// The LMS plugin's facts, when it is on and the product is a course.
$campus_lms = campus_course($campus_listing);

$campus_title    = (string) ($campus_listing['title'] ?? '');
$campus_price    = is_array($campus_listing['price'] ?? null) ? $campus_listing['price'] : null;
$campus_rating   = is_array($campus_listing['rating'] ?? null) ? $campus_listing['rating'] : [];
$campus_rating_n = (int) ($campus_rating['count'] ?? 0);
$campus_rating_a = isset($campus_rating['average']) && is_numeric($campus_rating['average']) ? (float) $campus_rating['average'] : null;
$campus_ratingline = $campus_rating_n > 0 && campus_ratings_on() ? campus_stars($campus_rating_a, $campus_rating_n) : '';
$campus_comments = osc_comments_enabled();
$campus_reviews  = $campus_comments ? campus_api('listings/' . $campus_id . '/comments', ['sort' => 'newest', 'limit' => 6]) : null;

$campus_rel     = campus_api('listings/' . $campus_id . '/related', ['limit' => 4, 'include' => 'rating', 'fields' => CAMPUS_CARD_FIELDS]);
$campus_related = array_values(array_filter((array) ($campus_rel['data'] ?? []), 'is_array'));

$campus_cat   = is_array($campus_listing['category'] ?? null) ? $campus_listing['category'] : [];
$campus_trail = array_values(array_filter((array) ($campus_cat['path'] ?? []), 'is_array'));
if (!empty($campus_cat['slug'])) {
    $campus_trail[] = $campus_cat;
}

campus_page_data_set('page', 'product');
campus_page_data_set('items', [campus_page_item($campus_listing, 0)]);

osc_enqueue_style('campus-catalogue', campus_asset('css/catalogue.css'));
osc_enqueue_style('campus-product', campus_asset('css/product.css'));
if ($campus_lms !== null) {
    osc_enqueue_style('campus-course', campus_asset('css/course.css'));
}
osc_register_script('campus-product', campus_asset('js/campus-product.js'));
osc_enqueue_script('campus-product');
if ($campus_comments) {
    osc_enqueue_style('campus-reviews', campus_asset('css/reviews.css'));
    osc_register_script('campus-reviews', campus_asset('js/campus-reviews.js'));
    osc_enqueue_script('campus-reviews');
}

// The partials read these as globals, as osc_current_web_theme_path() includes them inside a function.
foreach (compact('campus_lms', 'campus_listing', 'campus_title', 'campus_price', 'campus_trail', 'campus_ratingline', 'campus_reviews', 'campus_related') as $campus_k => $campus_v) {
    $GLOBALS[$campus_k] = $campus_v;
}

osc_current_web_theme_path('common/header.php');
?>
<div class="band">
    <div class="wrap course-top" data-product>
        <?php osc_current_web_theme_path('common/product/head.php'); ?>
        <?php osc_current_web_theme_path('common/product/buy.php'); ?>
    </div>
</div>
<div class="wrap course-body">
    <div class="course-main">
        <?php
        // A course leads with what you will learn and the plugin's outline; a plain product with its description.
        if ($campus_lms !== null) {
            osc_current_web_theme_path('common/product/learn.php');
            osc_run_hook('item_detail', osc_item());
            osc_current_web_theme_path('common/product/details.php');
            osc_current_web_theme_path('common/product/teacher.php');
        } else {
            osc_current_web_theme_path('common/product/details.php');
            osc_run_hook('item_detail', osc_item());
        }
        if ($campus_comments) {
            osc_current_web_theme_path('common/product/reviews.php');
        }
        osc_current_web_theme_path('common/product/related.php');
        ?>
    </div>
    <div class="course-aside-col" aria-hidden="true"></div>
</div>
<?php osc_current_web_theme_path('common/footer.php'); ?>
