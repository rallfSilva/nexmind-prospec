<?php

namespace App\Models;

use App\Pntp\Kind;
use App\Pntp\Level;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Órgão avaliado pelo PNTP: prefeitura, câmara, consórcio, estatal ou outro. */
class Agency extends Model
{
    protected $fillable = [
        'pntp_entity_id', 'name', 'uf', 'power', 'sphere', 'kind', 'municipality_ibge', 'municipality_key',
        'site', 'latest_cycle', 'latest_level', 'latest_index', 'previous_level',
    ];

    protected function casts(): array
    {
        return ['latest_index' => 'float', 'pntp_entity_id' => 'integer', 'latest_cycle' => 'integer'];
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class, 'municipality_ibge', 'ibge');
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class)->orderBy('cycle');
    }

    public function kindLabel(): string
    {
        return Kind::LABELS[$this->kind] ?? $this->kind;
    }

    public function scopeBelowSilver(Builder $query): Builder
    {
        return $query->whereIn('latest_level', Level::BELOW_SILVER);
    }
}
