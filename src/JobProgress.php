<?php
// SPDX-License-Identifier: GPL-3.0-or-later
// Copyright (C) 2026 MiloMix

namespace OsmExporter;

/**
 * Stato di avanzamento di un render, condiviso fra render.php (che scrive)
 * e progress.php (che legge da un'altra richiesta HTTP).
 *
 * Lo stato vive in un piccolo file JSON: non serve un database e sopravvive
 * al fatto che PHP serva le due richieste in processi diversi.
 */
class JobProgress
{
    private string $file;
    private array $state;
    private float $lastFlush = 0.0;
    /** @var callable|null Notifica in tempo reale verso la risposta HTTP in corso. */
    private $emitter = null;

    /**
     * Il server integrato di PHP su Windows serve una richiesta alla volta:
     * un endpoint di polling resterebbe in coda dietro al render. Per questo
     * l'avanzamento viene anche spinto sulla risposta in corso via emitter.
     */
    public function setEmitter(?callable $emitter): void
    {
        $this->emitter = $emitter;
    }

    private I18n $i18n;

    public function __construct(string $dir, string $id, ?I18n $i18n = null)
    {
        $this->i18n = $i18n ?? new I18n();
        if (!\is_dir($dir)) {
            @\mkdir($dir, 0775, true);
        }
        $this->file = $dir . '/' . \preg_replace('/[^a-zA-Z0-9_-]/', '', $id) . '.json';
        $this->state = [
            'id'        => $id,
            'status'    => 'pending',
            'step'      => $this->i18n->t('step.prepare'),
            'total'     => 0,
            'done'      => 0,
            'cached'    => 0,
            'failed'    => 0,
            'startedAt' => \microtime(true),
            'updatedAt' => \microtime(true),
            'error'     => null,
        ];
        $this->flush(true);
    }

    public static function read(string $dir, string $id): ?array
    {
        $file = $dir . '/' . \preg_replace('/[^a-zA-Z0-9_-]/', '', $id) . '.json';
        if (!\is_file($file)) {
            return null;
        }
        $raw = @\file_get_contents($file);
        if ($raw === false) {
            return null;
        }
        $data = \json_decode($raw, true);
        return \is_array($data) ? $data : null;
    }

    public function setTotal(int $total): void
    {
        $this->state['total'] = $total;
        $this->flush(true);
    }

    public function setStep(string $step, string $status = 'running'): void
    {
        $this->state['step']   = $step;
        $this->state['status'] = $status;
        $this->flush(true);
    }

    public function tileDone(bool $fromCache, bool $failed = false): void
    {
        $this->state['done']++;
        if ($fromCache) {
            $this->state['cached']++;
        }
        if ($failed) {
            $this->state['failed']++;
        }
        // Le scritture su disco sono limitate a ~10/s: con 600 tile non ha
        // senso riscrivere il file a ogni singolo download.
        $this->flush(false);
    }

    public function finish(array $result): void
    {
        $this->state['status'] = 'done';
        $this->state['step']   = $this->i18n->t('step.done');
        $this->state['result'] = $result;
        $this->flush(true);
    }

    public function fail(string $message): void
    {
        $this->state['status'] = 'error';
        $this->state['step']   = $this->i18n->t('step.error');
        $this->state['error']  = $message;
        $this->flush(true);
    }

    public function snapshot(): array
    {
        return $this->state;
    }

    private function flush(bool $force): void
    {
        $now = \microtime(true);
        if (!$force && ($now - $this->lastFlush) < 0.1) {
            return;
        }
        $this->lastFlush = $now;
        $this->state['updatedAt'] = $now;

        if ($this->emitter !== null) {
            ($this->emitter)($this->state);
        }

        $tmp = $this->file . '.tmp';
        if (@\file_put_contents($tmp, \json_encode($this->state)) !== false) {
            @\rename($tmp, $this->file);
        }
    }
}
