<?php

namespace App\Models;

use App\Pntp\Kind;
use App\Pntp\LeadScorer;
use App\Pntp\Level;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Órgão avaliado pelo PNTP: prefeitura, câmara, consórcio, estatal ou outro. */
class Agency extends Model
{
    protected $fillable = [
        'pntp_entity_id', 'name', 'uf', 'power', 'sphere', 'kind', 'municipality_ibge', 'municipality_key',
        'site', 'latest_cycle', 'latest_level', 'latest_index', 'previous_level', 'lead_score', 'score_reasons',
    ];

    protected function casts(): array
    {
        return ['latest_index' => 'float', 'pntp_entity_id' => 'integer', 'latest_cycle' => 'integer', 'lead_score' => 'integer', 'score_reasons' => 'array'];
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class, 'municipality_ibge', 'ibge');
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class)->orderBy('cycle');
    }

    public function opportunity(): HasOne
    {
        return $this->hasOne(Opportunity::class);
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class)->orderBy('name');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class)->orderByDesc('happened_at')->orderByDesc('id');
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(Reminder::class)->orderBy('due_at');
    }

    public function kindLabel(): string
    {
        return Kind::LABELS[$this->kind] ?? $this->kind;
    }

    /** Prefeitura ↔ câmara do mesmo município. */
    public function sibling(): ?self
    {
        $other = ['prefeitura' => 'camara', 'camara' => 'prefeitura'][$this->kind] ?? null;
        if (! $other || ! $this->municipality_ibge) {
            return null;
        }

        return self::where('municipality_ibge', $this->municipality_ibge)->where('kind', $other)->orderByDesc('latest_cycle')->first();
    }

    /** Motivos da pontuação na ordem das regras (o MySQL reordena as chaves do JSON). */
    public function orderedReasons(): array
    {
        $reasons = $this->score_reasons ?? [];

        return array_intersect_key(array_replace(LeadScorer::RULES, $reasons), $reasons);
    }

    public function scopeBelowSilver(Builder $query): Builder
    {
        return $query->whereIn('latest_level', Level::BELOW_SILVER);
    }
}
