<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Lembrete (próxima ação) de um vendedor sobre um órgão. */
class Reminder extends Model
{
    protected $fillable = ['agency_id', 'user_id', 'title', 'due_at', 'done_at', 'created_by'];

    protected function casts(): array
    {
        return ['due_at' => 'datetime', 'done_at' => 'datetime'];
    }

    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->whereNull('done_at');
    }

    public function isOverdue(): bool
    {
        return ! $this->done_at && $this->due_at->isPast();
    }
}
