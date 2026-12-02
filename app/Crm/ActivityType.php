<?php

namespace App\Crm;

/** Tipos de atividade do histórico. "etapa" é gravada pelo sistema quando a oportunidade muda de etapa. */
final class ActivityType
{
    /** @var array<string, string> */
    public const LABELS = [
        'ligacao' => 'Ligação',
        'whatsapp' => 'WhatsApp',
        'email' => 'E-mail',
        'reuniao' => 'Reunião on-line',
        'visita' => 'Visita',
        'nota' => 'Anotação',
    ];

    public const SYSTEM = ['etapa' => 'Mudança de etapa', 'responsavel' => 'Troca de responsável'];

    public static function label(string $type): string
    {
        return self::LABELS[$type] ?? self::SYSTEM[$type] ?? $type;
    }
}
