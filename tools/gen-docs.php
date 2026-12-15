<?php

/**
 * This file is part of milpa/psr14-bridge — explicit PSR-14 event bridge for Milpa apps.
 *
 * (c) Rodrigo Vicente - TeamX Agency — https://teamx.agency <hola@teamx.agency>
 *
 * @license Apache-2.0
 *
 * @link    https://github.com/getmilpa/psr14-bridge
 */

declare(strict_types=1);

/**
 * Generates the static API reference site for milpa/psr14-bridge.
 *
 * Usage: php tools/gen-docs.php --out <dir> [--css-base <url>] [--version <v>]
 */

require dirname(__DIR__) . '/vendor/autoload.php';

$opts = getopt('', ['out:', 'css-base:', 'version:']);
$out = is_string($opts['out'] ?? null) ? $opts['out'] : 'build/docs';
$cssBase = is_string($opts['css-base'] ?? null) ? $opts['css-base'] : 'https://cdn.jsdelivr.net/npm/@milpa/design@0.8.0';

$version = is_string($opts['version'] ?? null) ? $opts['version'] : null;
if ($version === null) {
    $manifest = dirname(__DIR__) . '/.github/.release-please-manifest.json';
    $data = is_file($manifest) ? json_decode((string) file_get_contents($manifest), true) : null;
    $version = is_array($data) && is_string($data['.'] ?? null) ? $data['.'] : 'dev';
}

$config = new Milpa\Docs\SiteConfig(
    brand: 'Milpa PSR-14 Bridge',
    nsPrefix: 'Milpa\\Psr14Bridge\\',
    installCommand: 'composer require milpa/psr14-bridge',
    repoUrl: 'https://github.com/getmilpa/psr14-bridge',
    pagesUrl: 'https://getmilpa.github.io/psr14-bridge/',
    heroParagraph: 'Explicit opt-in <strong>PSR-14</strong> <code>EventDispatcherInterface</code> and '
        . '<code>ListenerProviderInterface</code> bridge over <code>MilpaEventDispatcherInterface</code> '
        . 'with priority ordering, <code>StoppableEventInterface</code> support, and zero double-dispatch.',
    utmContent: 'psr14-bridge',
);

$count = (new Milpa\Docs\SiteGenerator(dirname(__DIR__) . '/src', $out, $cssBase, $version, $config))->generate();

echo "generated {$count} page(s) to {$out} (v{$version}, css-base: {$cssBase})\n";
exit(0);
