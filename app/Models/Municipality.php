<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Municipality extends Model
{
    protected $primaryKey = 'ibge';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = ['ibge', 'name', 'name_key', 'uf', 'population', 'population_year'];

    public function agencies(): HasMany
    {
        return $this->hasMany(Agency::class, 'municipality_ibge', 'ibge');
    }
}
