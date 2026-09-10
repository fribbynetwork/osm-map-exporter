<?php
// SPDX-License-Identifier: GPL-3.0-or-later
// Copyright (C) 2026 MiloMix

namespace OsmExporter;

/**
 * Traduzioni dell'interfaccia e dei messaggi del server.
 *
 * I testi stanno in resources/lang/<codice>.php come array chiave => testo,
 * con segnaposto {nome}. L'inglese e' la lingua di riserva: una chiave che
 * manca in un'altra lingua ricade sul testo inglese, poi sulla chiave stessa.
 */
class I18n
{
    public const DEFAULT = 'en';

    private const DIR = __DIR__ . '/../resources/lang';

    /** @var array<string, array<string, string>> */
    private static array $cache = [];

    private string $lang;

    public function __construct(string $lang = self::DEFAULT)
    {
        $this->lang = self::isAvailable($lang) ? $lang : self::DEFAULT;
    }

    /** @return array<string, string> codice => nome della lingua nella lingua stessa */
    public static function available(): array
    {
        return [
            'en' => 'English',
            'it' => 'Italiano',
        ];
    }

    public static function isAvailable(string $lang): bool
    {
        return isset(self::available()[$lang]);
    }

    /**
     * Lingua di una richiesta HTTP, in ordine di priorita': scelta esplicita
     * passata dal chiamante, parametro ?lang, cookie, Accept-Language del browser.
     */
    public static function fromRequest(?string $explicit = null): self
    {
        foreach ([$explicit, $_GET['lang'] ?? null, $_COOKIE['lang'] ?? null] as $candidate) {
            if (\is_string($candidate) && self::isAvailable($candidate)) {
                return new self($candidate);
            }
        }

        return new self(self::negotiate((string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '')));
    }

    /** Sceglie la lingua disponibile con il peso q piu' alto, es. "it-IT,it;q=0.9,en;q=0.8". */
    public static function negotiate(string $header): string
    {
        $best  = self::DEFAULT;
        $bestQ = -1.0;

        foreach (\explode(',', $header) as $part) {
            $bits = \explode(';', \trim($part));
            $tag  = \strtolower(\substr(\trim($bits[0]), 0, 2));
            $q    = 1.0;
            foreach (\array_slice($bits, 1) as $param) {
                if (\preg_match('/q\s*=\s*([\d.]+)/', $param, $m)) {
                    $q = (float) $m[1];
                }
            }
            if (self::isAvailable($tag) && $q > $bestQ) {
                $best  = $tag;
                $bestQ = $q;
            }
        }

        return $best;
    }

    public function lang(): string
    {
        return $this->lang;
    }

    public function has(string $key): bool
    {
        return isset(self::strings($this->lang)[$key]);
    }

    /** @param array<string, string|int|float> $params */
    public function t(string $key, array $params = []): string
    {
        $text = self::strings($this->lang)[$key]
            ?? self::strings(self::DEFAULT)[$key]
            ?? $key;

        foreach ($params as $name => $value) {
            $text = \str_replace('{' . $name . '}', (string) $value, $text);
        }

        return $text;
    }

    /**
     * Tutte le chiavi che iniziano con $prefix, senza il prefisso, completate
     * con l'inglese dove mancano. Serve a passare al browser solo i testi suoi.
     *
     * @return array<string, string>
     */
    public function group(string $prefix): array
    {
        $out = [];
        foreach (self::strings(self::DEFAULT) + self::strings($this->lang) as $key => $_) {
            if (\strncmp($key, $prefix, \strlen($prefix)) === 0) {
                $out[\substr($key, \strlen($prefix))] = $this->t($key);
            }
        }
        return $out;
    }

    /** @return array<string, string> */
    private static function strings(string $lang): array
    {
        if (!isset(self::$cache[$lang])) {
            $file = self::DIR . '/' . $lang . '.php';
            self::$cache[$lang] = \is_file($file) ? (array) require $file : [];
        }
        return self::$cache[$lang];
    }
}
