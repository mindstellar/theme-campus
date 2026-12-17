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

if (!function_exists('campus_inline_styles')) {
    /**
     * Swaps the theme's own stylesheet links and core's ui-common.css for inline <style> blocks in the same order, so the first paint waits on no CSS request.
     * Other links are left alone, and CSS comments are dropped.
     */
    function campus_inline_styles(string $html): string
    {
        // A child theme's own files first, then Campus's; url("../ points back at the folder the file came from.
        $active = osc_current_web_theme_url('');
        $roots  = [[$active . 'css/', WebThemes::getInstance()->getCurrentThemePath() . 'css/', $active]];
        if ($active !== CAMPUS_URL) {
            $roots[] = [CAMPUS_URL . 'css/', CAMPUS_DIR . '/css/', CAMPUS_URL];
        }
        $roots[] = [osc_assets_url('osclass/'), ABS_PATH . 'oc-includes/assets/osclass/', $active];
        $pattern = '#<link href="([^"?]+\.css)(?:\?[^"]*)?" rel="stylesheet" type="text/css" />\R?#';
        $inline  = static function (string $href) use ($roots): ?string {
            foreach ($roots as [$base, $dir, $theme]) {
                if (strpos($href, $base) === 0) {
                    $name = substr($href, strlen($base));
                    if (strpos($name, '..') !== false || !is_file($dir . $name)) {
                        return null;
                    }
                    $css = str_replace('url("../', 'url("' . $theme, (string) file_get_contents($dir . $name));

                    return '<style>' . trim((string) preg_replace('#/\*.*?\*/#s', '', $css)) . '</style>' . PHP_EOL;
                }
            }

            return null;
        };
        $out = preg_replace_callback($pattern, static fn (array $m): string => $inline($m[1]) ?? $m[0], $html);

        return $out ?? $html;
    }
}

// Charset, viewport, feed link, API address and page token, then the queued styles and scripts.
ob_start();
osc_head();
echo campus_inline_styles((string) ob_get_clean());

// Who is signed in, for the cart script. The id only; no cookie reads in JS.
echo '<meta name="campus-user" content="' . ((int) osc_logged_user_id() > 0 ? (int) osc_logged_user_id() : '') . '">' . PHP_EOL;

// Title, description, canonical and hreflang come from head-seo.php; core prints the share tags and JSON-LD.
osc_current_web_theme_path('common/head-seo.php');
?>
<script type="application/json" id="campus-page"><?php echo json_encode(campus_page_data(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR); ?></script>
<?php $campus_hero = campus_hero_photo(); ?>
<?php if ($campus_hero !== null) { ?>
<link rel="preload" as="image" href="<?php echo osc_esc_html($campus_hero['src']); ?>"<?php if (isset($campus_hero['srcset'])) { ?> imagesrcset="<?php echo osc_esc_html($campus_hero['srcset']); ?>" imagesizes="<?php echo osc_esc_html($campus_hero['sizes']); ?>"<?php } ?> fetchpriority="high">
<?php } ?>
<?php foreach (['fonts/hanken-grotesk-latin.woff2', 'fonts/bricolage-grotesque-latin.woff2'] as $campus_font_file) { ?>
<link rel="preload" href="<?php echo osc_esc_html(osc_current_web_theme_url($campus_font_file)); ?>" as="font" type="font/woff2" crossorigin>
<?php } ?>
<?php if (!campus_is_preview()) { ?>
<script>
/* Applies the visitor's saved colour scheme before first paint. Same code as js/campus-scheme.js. */
(function () {
  try {
    var v = localStorage.getItem('campus-scheme');
    if (v === 'light' || v === 'dark') {
      document.documentElement.setAttribute('data-theme', v);
    } else if (v === 'system') {
      document.documentElement.removeAttribute('data-theme');
    }
  } catch (e) {}
})();
</script>
<?php } ?>
