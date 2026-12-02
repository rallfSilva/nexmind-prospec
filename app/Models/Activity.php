<?php

namespace App\Models;

use App\Crm\ActivityType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Registro do histórico comercial de um órgão. */
class Activity extends Model
{
    protected $fillable = ['agency_id', 'user_id', 'type', 'body', 'happened_at'];

    protected function casts(): array
    {
        return ['happened_at' => 'datetime'];
    }

    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function typeLabel(): string
    {
        return ActivityType::label($this->type);
    }
}
