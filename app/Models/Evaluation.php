<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Nota de um órgão em um ciclo do PNTP, como publicada pela Atricon. */
class Evaluation extends Model
{
    protected $fillable = [
        'agency_id', 'cycle', 'level', 'level_raw', 'transparency_index', 'essentials',
        'evaluated', 'validated', 'reviewed', 'site', 'source_ref',
    ];

    protected function casts(): array
    {
        return [
            'cycle' => 'integer',
            'transparency_index' => 'float',
            'essentials' => 'float',
            'evaluated' => 'boolean',
            'validated' => 'boolean',
            'reviewed' => 'boolean',
        ];
    }

    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }
}
