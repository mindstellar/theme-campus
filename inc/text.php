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

/**
 * A per-language text: the visitor's language, then the site default, then $default.
 * In the customiser preview a drafted language wins over the stored one.
 */
function campus_text_setting(string $name, string $default = ''): string
{
    $value = trim(osc_settings_text_value($name, 'campus', osc_current_user_locale()));

    return $value !== '' ? $value : $default;
}
