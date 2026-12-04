<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cancha extends Model
{
    protected $table = 'cancha';
    protected $primaryKey = 'idcancha';
    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'direccion',
        'localidad',
        'capacidad',
        'activo',
    ];

    protected $casts = [
        'capacidad' => 'integer',
        'activo' => 'boolean',
    ];

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    public function partidos(): HasMany
    {
        return $this->hasMany(Partido::class, 'CANCHA_idcancha', 'idcancha');
    }
}
