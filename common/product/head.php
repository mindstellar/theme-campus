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

global $campus_listing, $campus_title, $campus_trail, $campus_ratingline, $campus_lms;

if (!function_exists('campus_product_summary')) {
    /**
     * The opening of the description as plain text, for the line under the title: the whole sentences that fit.
     * A first sentence that is too long is cut at a word and ends with an ellipsis.
     */
    function campus_product_summary(string $html, int $max = 190): string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) preg_replace('~<(?:/?(?:p|div|li|ul|ol|h[1-6]|blockquote)|br)\b[^>]*>~i', ' ', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        if (mb_strlen($text, 'UTF-8') <= $max) {
            return $text;
        }
        $fits = '';
        foreach (preg_split('/(?<=[.!?…])\s+/u', $text) ?: [] as $sentence) {
            if (mb_strlen($fits . ' ' . $sentence, 'UTF-8') > $max + 1) {
                break;
            }
            $fits = ltrim($fits . ' ' . $sentence);
        }
        if ($fits !== '') {
            return $fits;
        }
        $cut   = mb_substr($text, 0, $max, 'UTF-8');
        $space = mb_strrpos($cut, ' ', 0, 'UTF-8');

        return rtrim($space !== false && $space > $max / 2 ? mb_substr($cut, 0, $space, 'UTF-8') : $cut, ' ,.;:') . '…';
    }
}

if (!function_exists('campus_product_month')) {
    /**
     * "October 2026" for an API timestamp, in the page language when the intl extension is there.
     */
    function campus_product_month(string $iso): string
    {
        $when = strtotime($iso);
        if ($when === false) {
            return '';
        }
        if (class_exists('IntlDateFormatter')) {
            $fmt = new IntlDateFormatter(str_replace('-', '_', osc_current_user_locale()), IntlDateFormatter::NONE, IntlDateFormatter::NONE, 'UTC', null, 'LLLL y');
            $out = $fmt->format($when);
            if (is_string($out) && $out !== '') {
                return $out;
            }
        }

        return gmdate('F Y', $when);
    }
}

// Needs $campus_listing, $campus_title, $campus_trail and $campus_ratingline from item.php.
$campus_blurb   = (string) ($campus_listing['description'] ?? '');
$campus_summary = campus_product_summary(function_exists('osc_sanitize_html') ? (string) osc_sanitize_html($campus_blurb) : $campus_blurb);
// The course's teacher leads to their page when they have one, else to the block lower on the page; without one the seller's name stands in.
$campus_teacher     = campus_course_teacher($campus_lms);
$campus_teacher_url = $campus_teacher !== '' ? (campus_course_teacher_url($campus_lms) ?: '#teacher') : '';
if ($campus_teacher === '') {
    $campus_seller      = is_array($campus_listing['seller'] ?? null) ? $campus_listing['seller'] : [];
    $campus_teacher     = trim((string) ($campus_seller['name'] ?? ''));
    $campus_teacher_url = function_exists('campus_safe_url') ? campus_safe_url((string) ($campus_seller['url'] ?? '')) : '';
}
$campus_students = campus_course_int($campus_lms['students'] ?? null);
$campus_updated = campus_product_month((string) ($campus_listing['updated_at'] ?? ''));
?>
<div class="course-head">
    <nav class="crumbs" aria-label="<?php echo osc_esc_html(__('Breadcrumb', 'campus')); ?>">
        <a href="<?php echo osc_esc_html(campus_home_url()); ?>"><?php _e('Courses', 'campus'); ?></a>
        <?php foreach ($campus_trail as $campus_t) { ?>
            <span aria-hidden="true">›</span><a href="<?php echo osc_esc_html(osc_search_url(['sCategory' => (string) ($campus_t['slug'] ?? '')])); ?>"><?php echo osc_esc_html((string) ($campus_t['name'] ?? '')); ?></a>
        <?php } ?>
    </nav>
    <h1><?php echo osc_esc_html($campus_title); ?></h1>
    <?php if ($campus_summary !== '') { ?>
        <p class="sub"><?php echo osc_esc_html($campus_summary); ?></p>
    <?php } ?>
    <div class="course-facts">
        <?php if ($campus_ratingline !== '') { ?>
            <a class="rating" href="#reviews"><?php echo $campus_ratingline; ?></a>
        <?php } ?>
        <?php if ($campus_students > 0) { ?>
            <span class="students"><?php echo campus_icon('user', true); ?><?php echo osc_esc_html(sprintf(/* translators: %s: a number such as 1,480 */ _n('%s student', '%s students', $campus_students, 'campus'), campus_count($campus_students))); ?></span>
        <?php } ?>
        <?php if ($campus_teacher !== '') { ?>
            <span class="by"><?php echo sprintf(osc_esc_html(/* translators: %s: the teacher's name */ __('Taught by %s', 'campus')), $campus_teacher_url !== '' ? '<a href="' . osc_esc_html($campus_teacher_url) . '">' . osc_esc_html($campus_teacher) . '</a>' : '<b>' . osc_esc_html($campus_teacher) . '</b>'); ?></span>
        <?php } ?>
        <?php if ($campus_updated !== '') { ?>
            <span><?php echo osc_esc_html(sprintf(__('Updated %s', 'campus'), $campus_updated)); ?></span>
        <?php } ?>
    </div>
</div>
