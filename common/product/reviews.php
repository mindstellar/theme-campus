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

// Needs $campus_listing and $campus_reviews (the first comments page body, or null) from item.php.
global $campus_listing, $campus_reviews;

require_once CAMPUS_DIR . '/common/stars.php';

$campus_rating = is_array($campus_listing['rating'] ?? null) ? $campus_listing['rating'] : [];
$campus_rcount = (int) ($campus_rating['count'] ?? 0);
$campus_ravg   = isset($campus_rating['average']) && is_numeric($campus_rating['average']) ? (float) $campus_rating['average'] : null;
$campus_dist   = is_array($campus_rating['distribution'] ?? null) ? $campus_rating['distribution'] : [];
$campus_rlist  = is_array($campus_reviews['data'] ?? null) ? array_values(array_filter($campus_reviews['data'], 'is_array')) : [];
$campus_rnext  = is_string($campus_reviews['links']['next'] ?? null) ? $campus_reviews['links']['next'] : '';
$campus_rid    = (int) ($campus_listing['id'] ?? 0);
$campus_rin    = osc_is_web_user_logged_in();
$campus_stars  = campus_ratings_on();
$campus_ri18n  = [
    'more'    => __('Show more', 'campus'),
    'failed'  => __('Could not send your review, try again', 'campus'),
    'pending' => __('Thanks, it shows once it is approved', 'campus'),
    'posted'  => __('Thanks for your review', 'campus'),
    'already' => __('You already reviewed this', 'campus'),
    'pick'    => $campus_stars ? __('Choose a star rating or write a review', 'campus') : __('Write your review first', 'campus'),
    'anon'    => __('A student', 'campus'),
    'rated'   => __('Rated %s out of 5', 'campus'),
];

if (!function_exists('campus_review_item')) {
    /**
     * One review: avatar, name, stars and date, then the title and text.
     *
     * @param array<string,mixed> $c a comment from the API
     */
    function campus_review_item(array $c): string
    {
        $rating = isset($c['rating']) && is_numeric($c['rating']) && campus_ratings_on() ? min(5, (int) $c['rating']) : 0;
        $name   = trim((string) ($c['author']['name'] ?? ''));
        $when   = strtotime((string) ($c['published_at'] ?? ''));
        $title  = trim((string) ($c['title'] ?? ''));
        $body   = trim((string) ($c['body'] ?? ''));

        if ($rating < 1 && $title === '' && $body === '') {
            return '';
        }
        $shown    = $name !== '' ? $name : __('A student', 'campus');
        $initials = '';
        foreach (array_slice(preg_split('/\s+/u', $shown) ?: [], 0, 2) as $word) {
            $initials .= mb_strtoupper(mb_substr($word, 0, 1, 'UTF-8'), 'UTF-8');
        }
        $meta = [];
        if ($rating >= 1) {
            $meta[] = campus_stars_row($rating, (string) $rating);
        }
        if ($when !== false) {
            $meta[] = '<time datetime="' . osc_esc_html(gmdate('c', $when)) . '">' . osc_esc_html(gmdate('j M Y', $when)) . '</time>';
        }

        return '<article class="review"><header><span class="avatar" aria-hidden="true">' . osc_esc_html($initials) . '</span><div><b>' . osc_esc_html($shown) . '</b>'
            . ($meta !== [] ? '<small>' . implode(' · ', $meta) . '</small>' : '') . '</div></header>'
            . ($title !== '' ? '<h3>' . osc_esc_html($title) . '</h3>' : '')
            . ($body !== '' ? '<p>' . nl2br(osc_esc_html($body), false) . '</p>' : '')
            . '</article>';
    }
}
?>
<section id="reviews" data-reviews data-stars="<?php echo $campus_stars ? '1' : '0'; ?>" data-listing="<?php echo $campus_rid; ?>" data-i18n="<?php echo osc_esc_html((string) json_encode($campus_ri18n, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE)); ?>">
    <h2><?php _e('Student reviews', 'campus'); ?></h2>
    <?php if ($campus_stars && $campus_rcount > 0 && $campus_ravg !== null) { ?>
        <div class="reviews-sum">
            <div class="score">
                <b class="num"><?php echo osc_esc_html(number_format($campus_ravg, 1, '.', '')); ?></b>
                <?php echo campus_stars_row($campus_ravg, number_format($campus_ravg, 1, '.', '')); ?>
                <span class="num"><?php echo osc_esc_html(sprintf(_n('%d rating', '%d ratings', $campus_rcount, 'campus'), $campus_rcount)); ?></span>
            </div>
            <div class="bars num">
                <?php for ($campus_n = 5; $campus_n >= 1; $campus_n--) { ?>
                    <?php
                    $campus_c = (int) ($campus_dist[(string) $campus_n] ?? 0);
                    $campus_w = (int) round($campus_c / $campus_rcount * 100);
                    ?>
                    <div><span><?php echo osc_esc_html(sprintf(_n('%d star', '%d stars', $campus_n, 'campus'), $campus_n)); ?></span><div class="progress"><i style="inline-size:<?php echo $campus_w; ?>%"></i></div><span><?php echo $campus_w; ?>%</span></div>
                <?php } ?>
            </div>
        </div>
    <?php } elseif ($campus_rlist === []) { ?>
        <p class="rv-none"><?php _e('No reviews yet', 'campus'); ?></p>
    <?php } ?>
    <div class="review-list" data-review-list>
        <?php foreach ($campus_rlist as $campus_c) { ?>
            <?php echo campus_review_item($campus_c); ?>
        <?php } ?>
    </div>
    <?php if ($campus_rnext !== '') { ?>
        <button class="btn btn-secondary rv-more" type="button" data-review-more data-next="<?php echo osc_esc_html($campus_rnext); ?>"><?php _e('Show more', 'campus'); ?></button>
    <?php } ?>
    <div class="rvform" id="write-review">
        <?php if ($campus_rin) { ?>
            <form data-review-form novalidate>
                <?php echo campus_language_field(); ?>
                <h3><?php _e('Write a review', 'campus'); ?></h3>
                <?php if ($campus_stars) { ?>
                    <fieldset class="rate">
                        <legend><?php _e('Your rating', 'campus'); ?></legend>
                        <?php for ($campus_n = 5; $campus_n >= 1; $campus_n--) { ?>
                            <input type="radio" name="rating" id="rate-<?php echo $campus_n; ?>" value="<?php echo $campus_n; ?>">
                            <label for="rate-<?php echo $campus_n; ?>" title="<?php echo osc_esc_html(sprintf(_n('%d star', '%d stars', $campus_n, 'campus'), $campus_n)); ?>"><svg class="ico" aria-hidden="true"><use href="#i-star"/></svg><span class="sr"><?php echo osc_esc_html(sprintf(_n('%d star', '%d stars', $campus_n, 'campus'), $campus_n)); ?></span></label>
                        <?php } ?>
                    </fieldset>
                <?php } ?>
                <div class="field"><label for="rv-title"><?php _e('Title', 'campus'); ?></label><input id="rv-title" type="text" name="title" maxlength="100" autocomplete="off"></div>
                <div class="field"><label for="rv-body"><?php _e('Your review', 'campus'); ?></label><textarea id="rv-body" name="body" rows="4" maxlength="2000"></textarea></div>
                <div class="rvform-foot">
                    <button class="btn" type="submit"><?php _e('Send review', 'campus'); ?></button>
                    <p class="rv-msg" data-review-msg role="status" aria-live="polite"></p>
                </div>
            </form>
        <?php } else { ?>
            <p><a class="rv-signin" href="<?php echo osc_esc_html(osc_user_login_url()); ?>"><?php _e('Sign in to write a review', 'campus'); ?></a></p>
        <?php } ?>
    </div>
</section>
