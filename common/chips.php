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
 * A row of plain topic links that works without scripts.
 * Expects $campus_chips: a list of [label, url, count|null, bool current].
 */
if (!empty($campus_chips)) { ?>
    <div class="chips" role="group" aria-label="<?php echo osc_esc_html($campus_chips_label ?? __('Topics', 'campus')); ?>">
        <?php foreach ($campus_chips as $campus_chip) { ?>
            <a class="chip" href="<?php echo osc_esc_html((string) $campus_chip[1]); ?>"<?php echo !empty($campus_chip[3]) ? ' aria-current="true"' : ''; ?>><?php echo osc_esc_html((string) $campus_chip[0]); ?><?php if ($campus_chip[2] !== null) { ?><small><?php echo (int) $campus_chip[2]; ?></small><?php } ?></a>
        <?php } ?>
    </div>
<?php }
