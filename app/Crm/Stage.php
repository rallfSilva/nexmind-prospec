<?php

namespace App\Crm;

/** Etapas do funil de vendas. */
final class Stage
{
    /** @var array<string, string> */
    public const LABELS = [
        'novo' => 'Novo lead',
        'contato' => 'Primeiro contato',
        'diagnostico' => 'Diagnóstico apresentado',
        'proposta' => 'Proposta enviada',
        'negociacao' => 'Negociação',
        'ganho' => 'Ganho',
        'perdido' => 'Perdido',
    ];

    public const OPEN = ['novo', 'contato', 'diagnostico', 'proposta', 'negociacao'];

    public const CLOSED = ['ganho', 'perdido'];

    public static function label(?string $stage): string
    {
        return self::LABELS[$stage] ?? '—';
    }

    public static function isClosed(string $stage): bool
    {
        return in_array($stage, self::CLOSED, true);
    }
}
