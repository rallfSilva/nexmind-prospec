<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pessoa de contato no órgão, cadastrada pela equipe comercial. */
class Contact extends Model
{
    protected $fillable = ['agency_id', 'name', 'role', 'email', 'phone', 'notes', 'created_by'];

    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    /** Link de WhatsApp a partir do telefone (assume Brasil quando vier sem DDI). */
    public function whatsappUrl(): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $this->phone);
        if (strlen($digits) < 10) {
            return null;
        }

        return 'https://wa.me/'.(strlen($digits) <= 11 ? '55'.$digits : $digits);
    }
}
