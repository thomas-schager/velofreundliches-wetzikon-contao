#!/usr/bin/env php
<?php

declare(strict_types=1);

/*
 * Regenerates the minified CSS actually served to browsers (templates/page/layout/velo.html.twig
 * links to the .min.css files below, never the source ones) from the hand-authored, heavily
 * commented source files this project edits directly -- stripping comments/whitespace from the
 * source files themselves would throw away the "why" documentation this codebase relies on, so
 * only the delivered copy is compressed, never the source.
 *
 * Runs automatically on every `composer install`/`composer update` (see composer.json's
 * post-install-cmd/post-update-cmd) -- deploy.sh already runs `composer install` as its build
 * step before rsyncing the tree to the target, so the .min.css files travel with everything else
 * on every deploy with nothing extra to remember. The .min.css files are gitignored (pure build
 * output, regenerated deterministically from the committed source on every install) -- same
 * convention this project already uses for /vendor, /assets, /public/* etc.
 *
 * Uses matthiasmullie/minify, not a new dependency -- contao/core-bundle already requires it for
 * Contao's own classic CSS/JS combiner, so it's already sitting in vendor/ regardless of this
 * script (2026-12-27).
 *
 * KNOWN LIMITATION: this library's CSS minifier predates (and doesn't understand) the
 * "An+B of S" :nth-child/:nth-last-child selector syntax -- its whitespace-stripping regex
 * sometimes collapses e.g. ":nth-child(1 of .foo)" into the INVALID ":nth-child(1of .foo)",
 * which every browser then silently drops as an unparseable selector (no error anywhere, the
 * rule just stops applying). Confirmed to affect a bare digit immediately before "of"
 * (":nth-child(1 of S)", ":nth-child(2 of S)"); "odd"/"even"/"n+3"/"-n+1"/"-n+2" forms survive
 * untouched. If a future selector needs a specific numeric position with "of", prefer the
 * "-n+N of S" form (mathematically identical to "N of S" for a single value) over a bare
 * digit, and always grep the generated .min.css for "nth-child(" after adding one to confirm
 * it wasn't mangled -- found and fixed against .content-velo-feature-photo's row-pairing rules
 * in site.css, which this broke silently (2026-12-28).
 */

require __DIR__.'/../vendor/autoload.php';

use MatthiasMullie\Minify\CSS;

$files = [
    __DIR__.'/../files/themes/velo/css/fonts.css',
    __DIR__.'/../files/themes/velo/css/colors_and_type.css',
    __DIR__.'/../files/themes/velo/css/site.css',
];

foreach ($files as $source) {
    if (!is_file($source)) {
        fwrite(STDERR, "build-css: missing source file $source\n");
        exit(1);
    }

    // Same directory as the source -- relative url(...) references (fonts.css's own @font-face
    // src: url(../fonts/...) in particular) resolve identically either way, nothing to rewrite.
    $target = substr($source, 0, -4).'.min.css';

    $minifier = new CSS();
    // Disables the library's "inline small referenced files as base64 data-uris" feature
    // (default: anything <=5KB, which covers most of fonts.css's individual woff2 files) --
    // the opposite of what we want here: it bloats the CSS (base64 is ~33% bigger than the
    // binary it encodes) to save HTTP requests, a trade-off that made sense on HTTP/1.1 but
    // not for a plain "strip comments/whitespace" minification step on HTTP/2+. Without this,
    // fonts.min.css actually came out LARGER than fonts.css (confirmed: 20236 -> 23977 bytes).
    $minifier->setMaxImportSize(0);
    $minifier->add($source);
    $minifier->minify($target);

    printf(
        "build-css: %s -> %s (%d -> %d bytes)\n",
        basename($source),
        basename($target),
        filesize($source),
        filesize($target),
    );
}
