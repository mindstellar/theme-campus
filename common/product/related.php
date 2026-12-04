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

global $campus_related;

// Needs $campus_related (API listings) from item.php.
if ($campus_related === []) {
    return;
}
?>
<section class="related">
    <h2><?php _e('More courses like this', 'campus'); ?></h2>
    <div class="grid">
        <?php foreach ($campus_related as $campus_r) {
            echo campus_card($campus_r);
        } ?>
    </div>
</section>
