<?php
// SPDX-License-Identifier: GPL-3.0-or-later
// Copyright (C) 2026 MiloMix
/**
 * Proxy verso Nominatim per la ricerca dei luoghi.
 *
 * Passa da qui e non dal browser per rispettare la policy d'uso di Nominatim:
 * User-Agent identificativo, cache dei risultati e almeno un secondo fra due
 * richieste in uscita.
 */

$config = require __DIR__ . '/../bootstrap.php';
$i18n   = \OsmExporter\I18n::fromRequest();

\header('Content-Type: application/json; charset=utf-8');

$q = \trim((string) ($_GET['q'] ?? ''));
if (\mb_strlen($q) < 2) {
    echo \json_encode([]);
    exit;
}

$cacheFile = $config['paths']['geocode'] . '/' . \sha1($i18n->lang() . '|' . \mb_strtolower($q)) . '.json';

if (\is_file($cacheFile) && (\time() - \filemtime($cacheFile)) < $config['geocode_cache_ttl']) {
    \header('X-Cache: hit');
    \readfile($cacheFile);
    exit;
}

// Throttle globale: un solo file di lock condiviso fra tutte le richieste.
$stampFile = $config['paths']['geocode'] . '/.last-request';
if (\is_file($stampFile)) {
    $elapsed = \microtime(true) - (float) \file_get_contents($stampFile);
    if ($elapsed < $config['nominatim_min_delay']) {
        \usleep((int) (($config['nominatim_min_delay'] - $elapsed) * 1000000));
    }
}
\file_put_contents($stampFile, (string) \microtime(true));

$url = $config['nominatim_url'] . '?' . \http_build_query([
    'q'              => $q,
    'format'         => 'jsonv2',
    'limit'          => 8,
    'addressdetails' => 0,
]);

$ch = \curl_init($url);
\curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_TIMEOUT        => 15,
    CURLOPT_USERAGENT      => $config['user_agent'],
    // I nomi dei luoghi arrivano nella lingua dell'interfaccia, con l'inglese come riserva.
    CURLOPT_HTTPHEADER     => ['Accept: application/json', 'Accept-Language: ' . $i18n->lang() . ($i18n->lang() === 'en' ? '' : ',en')],
]);
if (!empty($config['ca_bundle'])) {
    \curl_setopt($ch, CURLOPT_CAINFO, $config['ca_bundle']);
}
$body = \curl_exec($ch);
$code = \curl_getinfo($ch, CURLINFO_HTTP_CODE);
\curl_close($ch);

if ($body === false || $code < 200 || $code >= 300) {
    \http_response_code(502);
    echo \json_encode(['error' => $i18n->t('error.geocode', ['code' => $code])]);
    exit;
}

$data = \json_decode($body, true);
if (!\is_array($data)) {
    echo \json_encode([]);
    exit;
}

$results = \array_map(static fn(array $r): array => [
    'name' => $r['display_name'] ?? '',
    'lat'  => (float) ($r['lat'] ?? 0),
    'lng'  => (float) ($r['lon'] ?? 0),
    'type' => $r['type'] ?? '',
    'bbox' => isset($r['boundingbox']) ? \array_map('floatval', $r['boundingbox']) : null,
], $data);

$json = \json_encode($results, JSON_UNESCAPED_UNICODE);
@\file_put_contents($cacheFile, $json);

\header('X-Cache: miss');
echo $json;
