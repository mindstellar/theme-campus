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

/** @var array<string,mixed> $config */
/** @var array<string,mixed> $row */

// The signed-in student's Continue strip takes the hero's place.
if (campus_home_strip()) {
    return;
}

$campus_title_default = __('Practical courses, taught by people who *do the work.*', 'campus');
$campus_title         = trim((string) ($config['title'] ?? ''));
$campus_text_default  = __('Short lessons, practice files and a certificate when you finish.', 'campus');
$campus_text          = trim((string) ($config['text'] ?? ''));
$campus_image         = campus_safe_image((string) ($config['image'] ?? ''));
$campus_alt           = trim((string) ($config['image_alt'] ?? ''));
$campus_chips         = !array_key_exists('popular', $config) || !empty($config['popular']) ? array_slice(campus_home_chips(), 0, 4) : [];
$campus_card          = campus_hero_card((int) ($config['course'] ?? 0));
// The head preloads the photo, so it does not wait behind the fonts and the card pictures.
$campus_photo         = $campus_image !== ''
    ? ['src' => $campus_image]
    : ['src' => campus_asset('img/hero-1200.webp'), 'srcset' => campus_asset('img/hero-800.webp') . ' 800w, ' . campus_asset('img/hero-1200.webp') . ' 1200w', 'sizes' => '(min-width: 961px) 46vw, 92vw'];
campus_hero_photo($campus_photo);
?>
<section class="hero"<?php echo campus_sec_attrs($row, __('Hero', 'campus')); ?>>
    <div class="wrap hero-grid">
        <div>
            <h1<?php echo campus_field_attr('title', $campus_title_default); ?>><?php echo campus_hero_title_html($campus_title !== '' ? $campus_title : $campus_title_default); ?></h1>
            <p class="hero-lead"<?php echo campus_field_attr('text', $campus_text_default); ?>><?php echo osc_esc_html($campus_text !== '' ? $campus_text : $campus_text_default); ?></p>
            <form class="big-search nocsrf" role="search" action="<?php echo osc_esc_html(osc_base_url(true)); ?>" method="get">
                <?php echo campus_language_field(); ?>
                <input type="hidden" name="page" value="search">
                <label for="campus-hero-q"><?php echo campus_icon('search'); ?><span class="visually-hidden"><?php _e('What do you want to learn?', 'campus'); ?></span>
                    <input id="campus-hero-q" type="search" name="sPattern" placeholder="<?php echo osc_esc_html(__('What do you want to learn?', 'campus')); ?>" autocomplete="off"></label>
                <button class="btn btn-lg" type="submit"><?php _e('Search courses', 'campus'); ?></button>
            </form>
            <?php if ($campus_chips !== []) { ?>
                <p class="popular"><?php _e('Popular:', 'campus'); ?>
                    <?php foreach ($campus_chips as $campus_c) { ?>
                        <a href="<?php echo osc_esc_html($campus_c[1]); ?>"><?php echo osc_esc_html($campus_c[0]); ?></a>
                    <?php } ?>
                </p>
            <?php } ?>
        </div>
        <div class="hero-art">
            <img src="<?php echo osc_esc_html($campus_photo['src']); ?>"<?php if (isset($campus_photo['srcset'])) { ?> srcset="<?php echo osc_esc_html($campus_photo['srcset']); ?>" sizes="<?php echo osc_esc_html($campus_photo['sizes']); ?>"<?php } ?> alt="<?php echo osc_esc_html($campus_alt !== '' || $campus_image !== '' ? $campus_alt : __('A student follows a lesson on a laptop at the kitchen counter', 'campus')); ?>" width="1200" height="675" fetchpriority="high" decoding="async">
            <?php if ($campus_card !== null) { ?>
                <div class="hero-card" aria-hidden="true">
                    <span class="hero-card-kick"><?php echo osc_esc_html(sprintf(/* translators: 1: a course title, 2: a section number */ __('%1$s · Section %2$d', 'campus'), $campus_card['course'], $campus_card['no'])); ?></span>
                    <?php if ($campus_card['section'] !== '') { ?><b class="hero-card-title"><?php echo osc_esc_html($campus_card['section']); ?></b><?php } ?>
                    <ol>
                        <?php foreach ($campus_card['rows'] as $campus_n => $campus_r) { ?>
                            <li<?php echo $campus_n === 0 ? ' class="is-done"' : ($campus_n === 1 ? ' class="is-now"' : ''); ?>><span><?php echo osc_esc_html($campus_r['title']); ?></span><span><?php echo osc_esc_html($campus_r['length']); ?></span></li>
                        <?php } ?>
                    </ol>
                </div>
            <?php } ?>
        </div>
    </div>
</section>
