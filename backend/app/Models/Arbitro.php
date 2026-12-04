<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Arbitro extends Model
{
    protected $table = 'arbitro';
    protected $primaryKey = 'idarbitro';
    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'apellidos',
        'telefono',
        'correo',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    public function designaciones(): HasMany
    {
        return $this->hasMany(PartidoHasArbitro::class, 'ARBITRO_idarbitro', 'idarbitro');
    }
}
