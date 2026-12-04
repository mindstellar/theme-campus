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

/*
 * The price choice, All / Free / Paid, as links to the same results. Expects $campus_state.
 */
$campus_prices = [
    ''     => __('All prices', 'campus'),
    'free' => __('Free', 'campus'),
    'paid' => __('Paid', 'campus'),
];
?>
<div class="chips price-filter" role="group" aria-label="<?php echo osc_esc_html(__('Price', 'campus')); ?>">
    <?php foreach ($campus_prices as $campus_key => $campus_label) { ?>
        <a class="chip" href="<?php echo osc_esc_html(campus_catalogue_url($campus_state, ['price' => $campus_key])); ?>"<?php echo $campus_key === $campus_state['price'] ? ' aria-current="true"' : ''; ?>><?php echo osc_esc_html($campus_label); ?></a>
    <?php } ?>
</div>
