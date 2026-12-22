<?php
// SPDX-License-Identifier: GPL-3.0-or-later
// Copyright (C) 2026 MiloMix
/**
 * Crea lo ZIP pronto da caricare su un sito, con le librerie gia' dentro.
 *
 *   php bin/build-release.php 1.1.0
 *
 * Parte dall'ultimo commit: le modifiche non salvate in git restano fuori.
 * Richiede git, l'estensione zip e "composer install" gia' eseguito.
 */

$version = $_SERVER['argv'][1] ?? '';
if (!\preg_match('/^\d+\.\d+\.\d+$/', $version)) {
    \fwrite(STDERR, "Uso: php bin/build-release.php 1.1.0\n");
    exit(1);
}

$root = \dirname(__DIR__);
\chdir($root);

if (!\is_file('vendor/autoload.php')) {
    \fwrite(STDERR, "Manca vendor/: esegui prima \"composer install\".\n");
    exit(1);
}

$prefix = 'osm-map-exporter/';
$file   = "dist/osm-map-exporter-$version.zip";
if (!\is_dir('dist')) {
    \mkdir('dist');
}

\exec('git archive --format=zip --prefix=' . $prefix . ' -o ' . \escapeshellarg($file) . ' HEAD', $out, $code);
if ($code !== 0) {
    \fwrite(STDERR, "git archive non riuscito.\n");
    exit(1);
}

$zip = new ZipArchive();
if ($zip->open($file) !== true) {
    \fwrite(STDERR, "Impossibile aprire $file.\n");
    exit(1);
}

// Screenshot e file di git non servono a chi installa.
for ($i = $zip->numFiles - 1; $i >= 0; $i--) {
    if (\preg_match('#^' . $prefix . '(docs/|\.git)#', $zip->getNameIndex($i))) {
        $zip->deleteIndex($i);
    }
}

// Delle librerie si lasciano fuori gli esempi e soprattutto i font: quello
// incluso e' "All Rights Reserved" e non si puo' ridistribuire. L'app usa il suo.
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('vendor', FilesystemIterator::SKIP_DOTS));
foreach ($files as $f) {
    $path = \str_replace('\\', '/', $f->getPathname());
    if (\preg_match('#/(docs|samples|\.github)/|/\.git|\.ttf$#', $path)) {
        continue;
    }
    $zip->addFile($path, $prefix . $path);
}
$zip->close();

\printf("%s  %d KB\n", $file, \filesize($file) / 1024);
