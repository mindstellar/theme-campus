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

/** The home page section types, in the order a new site shows them. */
const CAMPUS_SECTION_TYPES = ['campus.hero', 'campus.featured', 'campus.catalogue', 'campus.teachers', 'campus.promise'];

/** How many teachers the Teacher row holds. */
const CAMPUS_TEACHER_SLOTS = 6;

/**
 * The listings of one API query, or [].
 *
 * @param array<string,mixed> $query
 *
 * @return array<int,array<string,mixed>>
 */
function campus_section_listings(array $query): array
{
    $body = campus_api('listings', $query + ['include' => 'rating', 'fields' => CAMPUS_CARD_FIELDS]);

    return is_array($body['data'] ?? null) ? array_values(array_filter($body['data'], 'is_array')) : [];
}

/**
 * The top-level topics that hold a course, as chips: [name, address, count, current].
 *
 * @return array<int,array{0:string,1:string,2:int,3:bool}>
 */
function campus_home_chips(): array
{
    $chips = [];
    $body  = campus_api('categories', ['roots' => 'true']);
    foreach ((array) ($body['data'] ?? []) as $cat) {
        if (is_array($cat) && (int) ($cat['listings_count'] ?? 0) > 0) {
            $chips[] = [(string) ($cat['name'] ?? ''), (string) osc_search_url(['sCategory' => (string) ($cat['slug'] ?? '')]), (int) $cat['listings_count'], false];
        }
    }

    return $chips;
}

/**
 * The topics that hold a course as links, fullest first.
 *
 * @return array<int,array{label:string,url:string}>
 */
function campus_topic_links(): array
{
    $chips = campus_home_chips();
    usort($chips, static fn (array $a, array $b): int => $b[2] <=> $a[2]);

    return array_map(static fn (array $chip): array => ['label' => $chip[0], 'url' => $chip[1]], $chips);
}

/**
 * Whether the signed-in student's Continue strip is on the page; the hero gives way to it.
 */
function campus_home_strip(?bool $set = null): bool
{
    static $strip = false;
    if ($set !== null) {
        $strip = $set;
    }

    return $strip;
}

/**
 * The first course grid of the page is what the page data block lists.
 *
 * @param array<int,array<string,mixed>> $listings
 */
function campus_home_track(array $listings): void
{
    static $done = false;
    if (!$done && $listings !== []) {
        $done = true;
        campus_page_data_set('items', campus_page_items($listings));
    }
}

/**
 * A number setting kept between two limits.
 */
function campus_clamp(mixed $value, int $min, int $max, int $default): int
{
    $number = is_numeric($value) ? (int) $value : $default;

    return max($min, min($max, $number > 0 ? $number : $default));
}

/**
 * The product numbers an owner typed, in their order: whole numbers above zero, each once, eight at most.
 *
 * @return int[]
 */
function campus_picked_ids(string $typed): array
{
    $ids = [];
    foreach (preg_split('/[\s,;]+/', $typed) ?: [] as $part) {
        if (ctype_digit($part) && (int) $part > 0) {
            $ids[(int) $part] = (int) $part;
        }
    }

    return array_slice(array_values($ids), 0, 8);
}

/**
 * The courses of a Featured courses section. Courses marked as premium fall back to the newest when none is marked.
 *
 * @return array<int,array<string,mixed>>
 */
function campus_featured_listings(string $source, string $typed, int $count): array
{
    $newest = ['sort' => 'created', 'order' => 'desc', 'limit' => $count];
    if ($source === 'picked') {
        $ids = campus_picked_ids($typed);
        if ($ids === []) {
            return [];
        }
        $found = [];
        foreach (campus_section_listings(['ids' => implode(',', $ids), 'limit' => count($ids)]) as $listing) {
            $found[(int) ($listing['id'] ?? 0)] = $listing;
        }

        return array_values(array_filter(array_map(static fn (int $id): ?array => $found[$id] ?? null, $ids)));
    }
    if ($source === 'newest') {
        return campus_section_listings($newest);
    }
    $marked = campus_section_listings($newest + ['premium' => 'true']);

    return $marked !== [] ? $marked : campus_section_listings($newest);
}

/**
 * A hero heading as markup: escaped first, then the first *starred words* become the highlight.
 */
function campus_hero_title_html(string $title): string
{
    return (string) preg_replace('/\*(.+?)\*/u', '<span class="hl">$1</span>', osc_esc_html($title), 1);
}

/**
 * The hero photo of this page, set by the hero section and read by the head, which preloads it.
 *
 * @param array{src:string,srcset?:string,sizes?:string}|null $set
 *
 * @return array{src:string,srcset?:string,sizes?:string}|null
 */
function campus_hero_photo(?array $set = null): ?array
{
    static $photo = null;
    if ($set !== null) {
        $photo = $set;
    }

    return $photo;
}

/**
 * The card on the hero photo: the first section of a course that has three lessons, and those three.
 * Null without the LMS plugin, for a product that is not a course on the shop, or when no section is that long.
 *
 * @return array{course:string,no:int,section:string,rows:list<array{title:string,length:string}>}|null
 */
function campus_hero_card(int $itemId): ?array
{
    $outline = $itemId > 0 && function_exists('lms_course_outline') ? lms_course_outline($itemId) : null;
    foreach (is_array($outline) ? (array) ($outline['sections'] ?? []) : [] as $i => $section) {
        $rows = array_values(array_filter((array) ($section['rows'] ?? []), static fn ($row): bool => is_array($row) && ($row['type'] ?? '') === 'lesson'));
        if (count($rows) < 3) {
            continue;
        }

        return [
            'course'  => (string) ($outline['title'] ?? ''),
            'no'      => $i + 1,
            'section' => (string) ($section['title'] ?? ''),
            'rows'    => array_map(static fn (array $row): array => ['title' => (string) ($row['title'] ?? ''), 'length' => campus_duration((int) ($row['seconds'] ?? 0))], array_slice($rows, 0, 3)),
        ];
    }

    return null;
}

/**
 * The data attributes that let the customiser select a section in its preview frame.
 *
 * @param array<string,mixed> $row
 */
function campus_sec_attrs(array $row, string $label): string
{
    if (!campus_is_preview()) {
        return '';
    }
    $id = (string) ($row['s_key'] ?? $row['pk_i_id'] ?? '');

    return ' data-sec="' . osc_esc_html($id) . '" data-sec-name="' . osc_esc_html($label) . '"';
}

/**
 * The data attributes that let the customiser rewrite a text field live, with the text shown when it is empty.
 */
function campus_field_attr(string $name, string $default = ''): string
{
    if (!campus_is_preview()) {
        return '';
    }

    return ' data-field="' . osc_esc_html($name) . '"' . ($default !== '' ? ' data-default="' . osc_esc_html($default) . '"' : '');
}

/**
 * Run a section template with the owner's config and return what it prints.
 *
 * @param array<string,mixed> $config
 * @param array<string,mixed> $row
 */
function campus_render_section(string $name, array $config, array $row): string
{
    ob_start();
    require CAMPUS_DIR . '/common/sections/' . $name . '.php';

    return trim((string) ob_get_clean());
}

/**
 * The rows of the home page, top to bottom, read once: the drafted ones in the customiser preview, else the saved ones.
 *
 * @return array<int,array<string,mixed>>
 */
function campus_home_rows(bool $fresh = false): array
{
    static $rows = null;
    if ($rows !== null && !$fresh) {
        return $rows;
    }
    $rows = campus_is_preview() ? osc_customiser_preview_rows('home') : null;
    if ($rows === null) {
        $rows = class_exists('mindstellar\\widgets\\WidgetStore') ? array_values(\mindstellar\widgets\WidgetStore::rowsAt('home')) : [];
        usort($rows, static fn (array $a, array $b): int => [(int) ($a['i_order'] ?? 0), (int) ($a['pk_i_id'] ?? 0)] <=> [(int) ($b['i_order'] ?? 0), (int) ($b['pk_i_id'] ?? 0)]);
    }

    return $rows;
}

/**
 * The named teachers of one Teacher row config.
 *
 * @param array<string,mixed> $config
 *
 * @return array<int,array{n:int,name:string,line:string,about:string,photo:string}>
 */
function campus_teacher_entries(array $config): array
{
    $out = [];
    for ($n = 1; $n <= CAMPUS_TEACHER_SLOTS; $n++) {
        $name = trim((string) ($config[$n . '_name'] ?? ''));
        if ($name === '') {
            continue;
        }
        $out[] = [
            'n'     => $n,
            'name'  => $name,
            'line'  => trim((string) ($config[$n . '_line'] ?? '')),
            'about' => trim((string) ($config[$n . '_about'] ?? '')),
            'photo' => campus_safe_image((string) ($config[$n . '_photo'] ?? '')),
        ];
    }

    return $out;
}

/**
 * The Teacher row entry whose name matches, ignoring case and outer spaces; null when there is none.
 *
 * @return array{name:string,line:string,about:string,photo:string}|null
 */
function campus_teacher(string $name): ?array
{
    $want = mb_strtolower(trim($name), 'UTF-8');
    if ($want === '') {
        return null;
    }
    $type = function_exists('osc_widget_types') ? (osc_widget_types()['campus.teachers'] ?? null) : null;
    foreach (campus_home_rows() as $row) {
        if (($row['s_type'] ?? '') !== 'campus.teachers') {
            continue;
        }
        $config = json_decode((string) ($row['s_config'] ?? ''), true);
        if (!is_array($config) || ($config['_enabled'] ?? true) === false) {
            continue;
        }
        if (is_array($type) && class_exists('mindstellar\\widgets\\WidgetConfig')) {
            $config = \mindstellar\widgets\WidgetConfig::resolve($type, $config);
        }
        foreach (campus_teacher_entries($config) as $entry) {
            // A section text is stored with entities; a course's teacher arrives as typed.
            if (mb_strtolower(html_entity_decode($entry['name'], ENT_QUOTES | ENT_HTML5, 'UTF-8'), 'UTF-8') === $want) {
                unset($entry['n']);

                return $entry;
            }
        }
    }

    return null;
}

/**
 * Where the Featured courses section takes its courses from.
 *
 * @return array<string,string>
 */
function campus_featured_sources(): array
{
    return [
        'premium' => __('Courses marked as premium on the Products list', 'campus'),
        'newest'  => __('The newest courses', 'campus'),
        'picked'  => __('Courses I choose', 'campus'),
    ];
}

/**
 * Register the home page section types.
 */
function campus_register_sections(): void
{
    $render = static function (string $name): callable {
        return static function ($config, $row = []) use ($name): string {
            return campus_render_section($name, is_array($config) ? $config : [], is_array($row) ? $row : []);
        };
    };

    osc_register_widget('campus.hero', [
        'label'       => __('Hero', 'campus'),
        'description' => __('A big heading, a short text, the course search and a photo.', 'campus'),
        'group'       => 'Campus',
        'locations'   => ['home'],
        'render'      => $render('hero'),
        'fields'      => [
            ['name' => 'title', 'label' => __('Heading (put *stars* around the words to highlight)', 'campus'), 'type' => 'text', 'translate' => true],
            ['name' => 'text', 'label' => __('Text', 'campus'), 'type' => 'textarea', 'translate' => true],
            ['name' => 'image', 'label' => __('Photo', 'campus'), 'type' => 'image'],
            ['name' => 'image_alt', 'label' => __('What the photo shows, for screen readers', 'campus'), 'type' => 'text', 'translate' => true],
            ['name' => 'popular', 'label' => __('Show popular topics under the search', 'campus'), 'type' => 'checkbox', 'default' => 1],
            ['name' => 'course', 'label' => __('Course whose first lessons show on the photo: its product number (needs the LMS plugin; empty for none)', 'campus'), 'type' => 'number'],
        ],
    ]);

    osc_register_widget('campus.featured', [
        'label'       => __('Featured courses', 'campus'),
        'description' => __('A grid of the courses you want seen first.', 'campus'),
        'group'       => 'Campus',
        'locations'   => ['home'],
        'render'      => $render('featured'),
        'fields'      => [
            ['name' => 'title', 'label' => __('Heading', 'campus'), 'type' => 'text', 'translate' => true],
            ['name' => 'text', 'label' => __('Text under the heading', 'campus'), 'type' => 'text', 'translate' => true],
            ['name' => 'source', 'label' => __('Show', 'campus'), 'type' => 'select', 'default' => 'premium', 'options' => 'campus_featured_sources'],
            ['name' => 'ids', 'label' => __('Product numbers, separated by commas (the number after id= in a product\'s edit address)', 'campus'), 'type' => 'text', 'show_if' => ['source' => 'picked']],
            ['name' => 'count', 'label' => __('How many (4 to 8)', 'campus'), 'type' => 'number', 'default' => 4],
        ],
    ]);

    osc_register_widget('campus.catalogue', [
        'label'       => __('All courses', 'campus'),
        'description' => __('Topic links and a grid of the newest courses, with a link to all of them.', 'campus'),
        'group'       => 'Campus',
        'locations'   => ['home'],
        'render'      => $render('catalogue'),
        'fields'      => [
            ['name' => 'title', 'label' => __('Heading', 'campus'), 'type' => 'text', 'translate' => true],
            ['name' => 'count', 'label' => __('How many (4 to 12)', 'campus'), 'type' => 'number', 'default' => 12],
        ],
    ]);

    $teachers = [
        ['name' => 'title', 'label' => __('Heading', 'campus'), 'type' => 'text', 'translate' => true],
        ['name' => 'text', 'label' => __('Text under the heading', 'campus'), 'type' => 'text', 'translate' => true],
    ];
    for ($n = 1; $n <= CAMPUS_TEACHER_SLOTS; $n++) {
        $teachers[] = ['name' => $n . '_name', 'label' => sprintf(__('Teacher %d: name', 'campus'), $n), 'type' => 'text'];
        $teachers[] = ['name' => $n . '_line', 'label' => sprintf(__('Teacher %d: what they teach', 'campus'), $n), 'type' => 'text', 'translate' => true];
        $teachers[] = ['name' => $n . '_about', 'label' => sprintf(__('Teacher %d: about, shown on their course pages', 'campus'), $n), 'type' => 'textarea', 'translate' => true];
        $teachers[] = ['name' => $n . '_photo', 'label' => sprintf(__('Teacher %d: photo', 'campus'), $n), 'type' => 'image'];
    }
    osc_register_widget('campus.teachers', [
        'label'       => __('Teacher row', 'campus'),
        'description' => __('Up to six teachers with a round photo, a name and one line.', 'campus'),
        'group'       => 'Campus',
        'locations'   => ['home'],
        'render'      => $render('teachers'),
        'fields'      => $teachers,
    ]);

    osc_register_widget('campus.promise', [
        'label'       => __('Promise row', 'campus'),
        'description' => __('Three short columns about how the courses work.', 'campus'),
        'group'       => 'Campus',
        'locations'   => ['home'],
        'render'      => $render('promise'),
        'fields'      => [],
    ]);
}
osc_add_hook('init', 'campus_register_sections');

/**
 * Every type the home page can show: the theme's own and core's text blocks.
 *
 * @return string[]
 */
function campus_home_types(): array
{
    return array_merge(CAMPUS_SECTION_TYPES, ['core.rich_text', 'core.media_text']);
}

/**
 * Tell core what the owner can change in the customiser.
 */
function campus_customiser_support(): void
{
    osc_add_theme_support('customiser', [
        'locations' => [
            'home' => [
                'label'   => __('Home page', 'campus'),
                'types'   => campus_home_types(),
                'preview' => osc_base_url(),
            ],
        ],
        'settings'  => [
            'page'   => 'campus',
            'fields' => ['scheme', 'logo', 'logo_dark', 'announcement', 'footer_note'],
        ],
        'live'      => ['scheme' => 'data-theme'],
    ]);
}
osc_add_hook('init', 'campus_customiser_support');

/**
 * Put the five sections on a home page that has nothing Campus can show, so a new site and one that
 * comes from another theme both start with a full page. Rows left by another theme are kept, in front.
 */
function campus_seed_home_sections(): void
{
    if (!class_exists('mindstellar\\widgets\\WidgetStore')) {
        return;
    }
    $first = 0;
    foreach (\mindstellar\widgets\WidgetStore::rowsAt('home') as $row) {
        if (in_array((string) ($row['s_type'] ?? ''), campus_home_types(), true)) {
            return;
        }
        $first = max($first, (int) ($row['i_order'] ?? 0) + 1);
    }

    $teachers = ['title' => '', 'text' => ''];
    for ($n = 1; $n <= CAMPUS_TEACHER_SLOTS; $n++) {
        $teachers += [$n . '_name' => '', $n . '_line' => '', $n . '_about' => '', $n . '_photo' => ''];
    }
    $rows = [
        ['campus.hero', 'Hero', ['title' => '', 'text' => '', 'image' => '', 'image_alt' => '', 'popular' => 1, 'course' => '']],
        ['campus.featured', 'Featured courses', ['title' => '', 'text' => '', 'source' => 'premium', 'ids' => '', 'count' => 4]],
        ['campus.catalogue', 'All courses', ['title' => '', 'count' => 12]],
        ['campus.teachers', 'Teachers', $teachers],
        ['campus.promise', 'Promise', []],
    ];
    foreach ($rows as $i => [$type, $description, $config]) {
        \mindstellar\widgets\WidgetStore::add([
            's_description' => $description,
            's_location'    => 'home',
            'e_kind'        => 'HTML',
            's_content'     => '',
            'i_order'       => $first + $i,
            's_type'        => $type,
            's_config'      => (string) json_encode((object) $config, JSON_UNESCAPED_UNICODE),
        ]);
    }
}
