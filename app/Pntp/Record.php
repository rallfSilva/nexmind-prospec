<?php

namespace App\Pntp;

/** Uma linha da planilha da Atricon, já no formato padronizado. */
final class Record
{
    public function __construct(
        public readonly ?int $entityId,
        public readonly string $name,
        public readonly string $uf,
        public readonly string $power,
        public readonly string $sphere,
        public readonly string $kind,
        public readonly ?string $municipality,
        public readonly ?int $ibge,
        public readonly string $level,
        public readonly string $levelRaw,
        public readonly ?float $index,
        public readonly ?float $essentials,
        public readonly bool $evaluated,
        public readonly ?bool $validated,
        public readonly ?bool $reviewed,
        public readonly ?string $site,
        public readonly ?string $sourceRef,
    ) {}
}
