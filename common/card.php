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

if (!function_exists('campus_card')) {
    /**
     * One course card from one API listing; the whole card is the link. A course adds its teacher
     * and its lessons line. A course with a teacher page is two links (the title, the teacher), so the title link is stretched over the card.
     * Options: `eager` (bool) loads the photo at once instead of lazily.
     *
     * @param array<string,mixed> $listing
     * @param array<string,mixed> $opts
     */
    function campus_card(array $listing, array $opts = []): string
    {
        require_once CAMPUS_DIR . '/common/stars.php';

        $title = (string) ($listing['title'] ?? '');
        $url   = (string) ($listing['url'] ?? '#');
        $price = is_array($listing['price'] ?? null) ? $listing['price'] : null;
        $photo = $listing['photos'][0] ?? null;
        $big   = is_array($photo) ? (string) ($photo['preview'] ?? $photo['thumbnail'] ?? '') : '';
        $small = is_array($photo) ? (string) ($photo['thumbnail'] ?? '') : '';
        $free  = $price !== null && is_numeric($price['amount'] ?? null) && (float) $price['amount'] === 0.0;

        $rating = is_array($listing['rating'] ?? null) ? $listing['rating'] : [];
        $avg    = isset($rating['average']) && is_numeric($rating['average']) ? (float) $rating['average'] : null;
        $stars  = $avg !== null && campus_ratings_on() ? campus_stars($avg, (int) ($rating['count'] ?? 0)) : '';

        $course  = campus_course($listing);
        $teacher = campus_course_teacher($course);
        $by      = $teacher !== '' ? campus_course_teacher_url($course) : '';
        $meta    = $course !== null ? campus_course_meta($course) : '';

        // Only the first four photos of a page load at once.
        static $eagerLeft = 4;
        $eager            = !empty($opts['eager']) && $eagerLeft-- > 0;

        ob_start();
        ?>
<<?php echo $by !== '' ? 'article class="card card-split"' : 'a class="card" href="' . osc_esc_html($url) . '"'; ?>>
    <span class="card-media">
        <?php if ($big !== '') { ?>
            <img src="<?php echo osc_esc_html($big); ?>"<?php if ($small !== '' && $small !== $big) { ?> srcset="<?php echo osc_esc_html($small); ?> 240w, <?php echo osc_esc_html($big); ?> 800w" sizes="(min-width: 1181px) 290px, (min-width: 721px) 31vw, 46vw"<?php } ?> alt="" width="800" height="450" loading="<?php echo $eager ? 'eager' : 'lazy'; ?>" decoding="async">
        <?php } else { ?>
            <span class="card-none" aria-hidden="true"></span>
        <?php } ?>
    </span>
    <?php if ($by !== '') { ?>
        <h3><a href="<?php echo osc_esc_html($url); ?>"><?php echo osc_esc_html($title); ?></a></h3>
        <span class="by"><?php echo sprintf(osc_esc_html(/* translators: %s: the teacher's name, linked */ __('Taught by %s', 'campus')), '<a href="' . osc_esc_html($by) . '">' . osc_esc_html($teacher) . '</a>'); ?></span>
    <?php } else { ?>
        <h3><?php echo osc_esc_html($title); ?></h3>
        <?php if ($teacher !== '') { ?>
            <span class="by"><?php echo osc_esc_html($teacher); ?></span>
        <?php } ?>
    <?php } ?>
    <?php if ($stars !== '') { ?>
        <span class="rating"><?php echo $stars; ?></span>
    <?php } ?>
    <?php if ($meta !== '') { ?>
        <span class="meta"><?php echo osc_esc_html($meta); ?></span>
    <?php } ?>
    <?php if ($free) { ?>
        <span class="price-row"><span class="tag tag-free"><?php echo osc_esc_html(__('Free', 'campus')); ?></span></span>
    <?php } elseif ($price !== null) { ?>
        <span class="price-row"><span class="price"><?php echo campus_price($price); ?></span></span>
    <?php } ?>
</<?php echo $by !== '' ? 'article' : 'a'; ?>>
        <?php
        return trim((string) ob_get_clean());
    }
}
