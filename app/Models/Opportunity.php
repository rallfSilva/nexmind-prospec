<?php

namespace App\Models;

use App\Crm\Stage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Oportunidade de venda: uma por órgão, com responsável e etapa do funil. */
class Opportunity extends Model
{
    protected $fillable = ['agency_id', 'user_id', 'stage', 'value', 'lost_reason', 'stage_changed_at', 'closed_at'];

    protected function casts(): array
    {
        return ['value' => 'float', 'stage_changed_at' => 'datetime', 'closed_at' => 'datetime'];
    }

    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function stageLabel(): string
    {
        return Stage::label($this->stage);
    }
}
