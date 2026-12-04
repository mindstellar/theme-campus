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
 * Colours: every token is set for light, for [data-theme="dark"] and for a dark device (the same values), the
 * certificate's paper colours are set once, and no component sheet uses a raw colour or a dark rule without its twin.
 * Sides: every sheet keeps to logical properties, so a right-to-left page mirrors without its own rules.
 * Usage:  php tests/tokens.php
 */

const TOKENS = [
    'bg', 'surface', 'surface-2', 'surface-3', 'ink', 'ink-2', 'ink-muted', 'rule', 'rule-strong',
    'brand', 'brand-hover', 'brand-ink', 'brand-tint', 'on-brand', 'band', 'band-ink', 'band-muted',
    'mark', 'mark-soft', 'on-mark', 'star', 'success', 'success-tint', 'danger', 'danger-tint',
    'warn-ink', 'warn-tint', 'shadow-lift', 'shadow-pop',
];

const PAPER = ['paper', 'paper-ink', 'paper-ink-muted', 'paper-brand', 'paper-band', 'paper-rule', 'paper-mark', 'paper-hand', 'paper-shadow'];

$root   = dirname(__DIR__);
$css    = (string) @file_get_contents($root . '/css/tokens.css');
$failed = 0;
$checks = 0;

$fail = static function (string $message) use (&$failed): void {
    $failed++;
    echo "FAIL  $message\n";
};

/** The declarations of the first rule that opens with $selector (outside any at-rule unless $from is given). */
$block = static function (string $text, string $selector): string {
    $at = strpos($text, $selector . ' {');
    if ($at === false) {
        return '';
    }
    $open = strpos($text, '{', $at);
    $end  = strpos($text, '}', (int) $open);

    return $open === false || $end === false ? '' : substr($text, $open + 1, $end - $open - 1);
};

$declared = static function (string $body): array {
    preg_match_all('/(--[a-z0-9-]+)\s*:\s*([^;]+);/', $body, $m);

    return array_combine($m[1], array_map('trim', $m[2])) ?: [];
};

// The media block: from its opening line to the matching close.
$mediaAt = strpos($css, '@media (prefers-color-scheme: dark)');
$media   = '';
if ($mediaAt !== false) {
    $depth = 0;
    $len   = strlen($css);
    for ($i = (int) strpos($css, '{', $mediaAt); $i < $len; $i++) {
        $depth += $css[$i] === '{' ? 1 : ($css[$i] === '}' ? -1 : 0);
        if ($depth === 0) {
            $media = substr($css, $mediaAt, $i - $mediaAt + 1);
            break;
        }
    }
}

$light = $declared($block($css, ':root'));
$dark  = $declared($block($css, ':root[data-theme="dark"]'));
$auto  = $declared($block($media, ':root:not([data-theme="light"])'));

foreach (['light' => $light, '[data-theme="dark"]' => $dark, 'prefers-color-scheme: dark' => $auto] as $label => $set) {
    foreach (TOKENS as $token) {
        $checks++;
        if (!isset($set['--' . $token]) || $set['--' . $token] === '') {
            $fail("--$token is not set for $label");
        }
    }
}

foreach (TOKENS as $token) {
    $checks++;
    if (($dark['--' . $token] ?? null) !== ($auto['--' . $token] ?? null)) {
        $fail("--$token differs between [data-theme=\"dark\"] and the system dark block");
    }
}

foreach (PAPER as $token) {
    $checks++;
    if (($light['--' . $token] ?? '') === '') {
        $fail("--$token is not set");
    }
    if (isset($dark['--' . $token]) || isset($auto['--' . $token])) {
        $fail("--$token changes in the dark scheme");
    }
}

// When CAMPUS_DESIGN names a design token table, light and dark values must also match it.
$design = (string) getenv('CAMPUS_DESIGN');
if ($design !== '' && is_file($design)) {
    foreach (file($design, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
        if (!preg_match('/^\|\s*(`--[^|]+?`)\s*\|\s*([^|]+?)\s*\|\s*([^|]+?)\s*\|/', $line, $m)) {
            continue;
        }
        preg_match_all('/--[a-z0-9-]+/', $m[1], $names);
        preg_match_all('/#[0-9a-f]{6}/i', $m[2], $lv);
        preg_match_all('/#[0-9a-f]{6}/i', $m[3], $dv);
        if (count($names[0]) !== count($lv[0]) || count($lv[0]) !== count($dv[0])) {
            continue;
        }
        foreach ($names[0] as $i => $name) {
            $checks += 2;
            if (strtolower($light[$name] ?? '') !== strtolower($lv[0][$i])) {
                $fail("$name light is " . ($light[$name] ?? 'missing') . ', design says ' . $lv[0][$i]);
            }
            if (strtolower($dark[$name] ?? '') !== strtolower($dv[0][$i])) {
                $fail("$name dark is " . ($dark[$name] ?? 'missing') . ', design says ' . $dv[0][$i]);
            }
        }
    }
}

// Components take colour from tokens. Mask images may name black.
$raw = '/#[0-9a-f]{3,8}\b|\b(?:rgba?|hsla?|hwb|lab|lch|oklab|oklch)\((?!var\()/i';
// Sides, sizes and offsets named by left, right, top, bottom, width or height.
$physical = '/(?<![\w-])(?:(?:margin|padding|border)-(?:left|right|top|bottom)(?:-[a-z]+)?|border-(?:top|bottom)-(?:left|right)-radius|(?:min-|max-)?(?:width|height)|left|right|top|bottom)\s*:/';
$sided    = '/(?<![\w-])(?:text-align|float|clear)\s*:\s*(?:left|right)\b/';
// A four-value shorthand whose left and right differ. border-radius corners are checked in pairs.
$uneven = static function (string $text): ?string {
    preg_match_all('/(?<![\w-])(margin|padding|inset|border-width|border-radius)\s*:\s*([^;{}]+)/', $text, $all, PREG_SET_ORDER);
    foreach ($all as $m) {
        $parts = preg_split('/\s+(?![^(]*\))/', trim((string) preg_replace('/\s*!important/', '', $m[2]))) ?: [];
        if (count($parts) !== 4 || str_contains($m[2], '/')) {
            continue;
        }
        $mirrored = $m[1] === 'border-radius' ? $parts[0] === $parts[1] && $parts[2] === $parts[3] : $parts[1] === $parts[3];
        if (!$mirrored) {
            return trim($m[0]);
        }
    }

    return null;
};
foreach (glob($root . '/css/*.css') ?: [] as $file) {
    $name = basename($file);
    $text = (string) preg_replace('#/\*.*?\*/#s', '', (string) file_get_contents($file));
    // A rule for the forced dark scheme has a twin for a dark device on "System", with the same declarations.
    if ($name !== 'tokens.css') {
        $flat = (string) preg_replace('/\s+/', ' ', $text);
        preg_match_all('/:root\[data-theme="dark"\] ([^{}]+?) ?\{([^{}]*)\}/', $flat, $forced, PREG_SET_ORDER);
        foreach ($forced as [, $selector, $body]) {
            $checks++;
            $twin = '/@media \(prefers-color-scheme: dark\) \{(?:[^{}]*\{[^{}]*\})*? ?:root:not\(\[data-theme="light"\]\) ' . preg_quote($selector, '/') . ' ?\{' . preg_quote($body, '/') . '\}/';
            if (preg_match($twin, $flat) !== 1) {
                $fail($name . ': the dark rule for "' . $selector . '" has no twin under prefers-color-scheme: dark');
            }
        }
    }
    if ($name !== 'tokens.css') {
        $checks++;
        if (preg_match($raw, $text, $hit) === 1) {
            $fail($name . ' uses a raw colour: ' . $hit[0]);
        }
    }
    $rules = (string) preg_replace('/@media[^{]*/', '', $text);
    $checks += 3;
    if (preg_match_all($physical, $rules, $hits) > 0) {
        $fail($name . ' uses ' . count($hits[0]) . ' physical properties, first: ' . $hits[0][0]);
    }
    if (preg_match($sided, $rules, $hit) === 1) {
        $fail($name . ' names a side: ' . $hit[0]);
    }
    $hit = $uneven($rules);
    if ($hit !== null) {
        $fail($name . ' has a shorthand that does not mirror: ' . $hit);
    }
}

echo $failed === 0 ? "PASS  $checks checks\n" : "$failed failed\n";
exit($failed === 0 ? 0 : 1);
