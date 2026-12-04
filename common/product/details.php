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

global $campus_listing;

// The description as rich text (cleaned again here, blank lines made paragraphs) and any custom fields. Needs $campus_listing from item.php.
$campus_desc = trim((string) ($campus_listing['description'] ?? ''));
if ($campus_desc !== '' && function_exists('osc_sanitize_html')) {
    $campus_desc = trim((string) osc_sanitize_html($campus_desc));
}
if ($campus_desc !== '' && function_exists('osc_autop')) {
    $campus_desc = trim((string) osc_autop($campus_desc));
}
// A date comes as an RFC 3339 string and a date interval as {from, to}; other arrays are lists.
$campus_date  = static fn (?string $d): string => $d === null || $d === '' ? '' : (function_exists('osc_format_date') ? (string) osc_format_date($d) : $d);
$campus_value = static function (array $f) use ($campus_date): string {
    $v = $f['value'] ?? '';
    if (is_array($v) && (array_key_exists('from', $v) || array_key_exists('to', $v))) {
        return implode(' – ', array_filter([$campus_date($v['from'] ?? null), $campus_date($v['to'] ?? null)], 'strlen'));
    }
    if (is_array($v)) {
        return implode(', ', array_map('strval', array_filter($v, 'is_scalar')));
    }
    if (($f['type'] ?? '') === 'date' && is_string($v)) {
        return $campus_date($v);
    }

    return is_scalar($v) ? (string) $v : '';
};
$campus_fields = [];
foreach ((array) ($campus_listing['custom_fields'] ?? []) as $campus_f) {
    if (is_array($campus_f) && isset($campus_f['name']) && $campus_value($campus_f) !== '') {
        $campus_fields[] = ['name' => $campus_f['name'], 'value' => $campus_value($campus_f)];
    }
}
if ($campus_desc === '' && $campus_fields === []) {
    return;
}
?>
<?php if ($campus_desc !== '') { ?>
    <section>
        <h2><?php _e('About this course', 'campus'); ?></h2>
        <div class="prose"><?php echo $campus_desc; ?></div>
    </section>
<?php } ?>
<?php if ($campus_fields !== []) { ?>
    <section>
        <h2><?php _e('Details', 'campus'); ?></h2>
        <dl class="specs">
            <?php foreach ($campus_fields as $campus_f) {
                $campus_v = $campus_f['value']; ?>
                <dt><?php echo osc_esc_html((string) $campus_f['name']); ?></dt>
                <dd><?php echo osc_esc_html($campus_v); ?></dd>
            <?php } ?>
        </dl>
    </section>
<?php } ?>
