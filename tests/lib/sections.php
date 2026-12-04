<?php
/*
 * This file is part of Campus, a Shopclass (Mindstellar) theme.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 *
 * Distributed under the GNU General Public License v3.0 or later. See LICENSE.
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

/**
 * Stand-ins for core's widget rows (WidgetStore::$rows) and for the theme helpers the home sections call.
 * Of the API only the transport is stood in: osc_api_get() answers through $GLOBALS['api'], a function of
 * (path, query) whose null is a 503, and a test that starts a new request calls campus_new_request().
 */

namespace mindstellar\widgets {
    final class WidgetStore
    {
        /** @var array<int,array<string,mixed>> */
        public static array $rows = [];
        public static int $next   = 1;

        public static function idsAt(string $location): array
        {
            return array_keys(self::rowsAt($location));
        }

        public static function rowsAt(string $location): array
        {
            return array_filter(self::$rows, static fn (array $r): bool => $r['s_location'] === $location);
        }

        public static function add(array $row): int
        {
            $id              = self::$next++;
            self::$rows[$id] = ['pk_i_id' => (string) $id] + array_map('strval', $row);

            return $id;
        }

        /** Test helper: replace the home rows with typed rows of [type, config]. */
        public static function home(array $rows): void
        {
            self::$rows = [];
            foreach ($rows as $i => [$type, $config]) {
                self::add(['s_location' => 'home', 'i_order' => $i, 's_type' => $type, 's_config' => json_encode((object) $config)]);
            }
        }
    }
}

namespace {
    $GLOBALS['widgetTypes'] = [];
    $GLOBALS['preview']     = false;
    $GLOBALS['previewRows'] = null;
    $GLOBALS['api']         = static fn (string $path, array $query): ?array => null;
    $GLOBALS['pageData']    = [];

    function osc_add_hook(string $hook, $fn, int $priority = 5): void
    {
    }
    function osc_register_widget(string $id, array $spec): void
    {
        $GLOBALS['widgetTypes'][$id] = $spec;
    }
    function osc_widget_types(): array
    {
        return $GLOBALS['widgetTypes'];
    }
    /** As core: an unknown type and a row with _enabled false print nothing. */
    function osc_render_widget(array $row): void
    {
        $type   = $GLOBALS['widgetTypes'][$row['s_type'] ?? ''] ?? null;
        $config = json_decode((string) ($row['s_config'] ?? ''), true);
        $config = is_array($config) ? $config : [];
        if ($type !== null && ($config['_enabled'] ?? true) !== false) {
            echo ($type['render'])($config, $row);
        }
    }
    function osc_customiser_preview_rows(string $location): ?array
    {
        return $GLOBALS['previewRows'];
    }
    function osc_base_url(bool $withIndex = false): string
    {
        return 'http://school.test/' . ($withIndex ? 'index.php' : '');
    }
    function osc_search_url(array $query = []): string
    {
        return '/search' . ($query === [] ? '' : '?' . http_build_query($query));
    }
    function campus_is_preview(): bool
    {
        return $GLOBALS['preview'];
    }
    function osc_api_get(string $path, array $query = []): array
    {
        $body = ($GLOBALS['api'])($path, $query);

        return $body === null ? ['status' => 503] : ['status' => 200, 'body' => $body];
    }
    /** The LMS plugin's theme helper: outlines come from $GLOBALS['outline'], by product number. */
    function lms_course_outline(int $itemId): ?array
    {
        return $GLOBALS['outline'][$itemId] ?? null;
    }
    /** Forget what the last request read from the API and whether a read failed. */
    function campus_new_request(): void
    {
        $state = &campus_api_state();
        $state = ['seen' => [], 'failed' => false, 'logged' => true, 'said' => false];
    }
    function campus_asset(string $file): string
    {
        return '/theme/' . $file;
    }
    function campus_icon(string $name, bool $small = false): string
    {
        return '[ico:' . $name . ']';
    }
    function campus_card(array $listing, array $opts = []): string
    {
        return '[card:' . ($listing['id'] ?? '') . ']';
    }
    function campus_page_data_set(string $key, $value): void
    {
        $GLOBALS['pageData'][$key] = $value;
    }
    function campus_page_items(array $listings): array
    {
        return array_column($listings, 'id');
    }
}
