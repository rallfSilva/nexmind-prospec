<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportRun extends Model
{
    protected $fillable = [
        'cycle', 'file_name', 'status', 'rows_read', 'evaluations_saved', 'agencies_created',
        'rows_skipped', 'level_counts', 'message', 'user_id',
    ];

    protected function casts(): array
    {
        return ['level_counts' => 'array', 'cycle' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
