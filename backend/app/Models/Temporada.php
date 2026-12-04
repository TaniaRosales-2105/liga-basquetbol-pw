<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Temporada extends Model
{
    protected $table = 'temporada';
    protected $primaryKey = 'idtemporada';
    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'division',
        'cupo_equipos',
        'puntos_victoria',
        'puntos_derrota',
        'fecha_inicio',
        'fecha_fin',
        'estado',
        'activo',
    ];

    protected $casts = [
        'cupo_equipos' => 'integer',
        'puntos_victoria' => 'integer',
        'puntos_derrota' => 'integer',
        'activo' => 'boolean',
    ];

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    public function inscripciones(): HasMany
    {
        return $this->hasMany(EquipoHasTemporada::class, 'TEMPORADA_idtemporada', 'idtemporada');
    }

    public function jornadas(): HasMany
    {
        return $this->hasMany(Jornada::class, 'TEMPORADA_idtemporada', 'idtemporada');
    }

    public function partidos(): HasMany
    {
        return $this->hasMany(Partido::class, 'TEMPORADA_idtemporada', 'idtemporada');
    }

    public function fasesPlayoff(): HasMany
    {
        return $this->hasMany(FasePlayoff::class, 'TEMPORADA_idtemporada', 'idtemporada')->orderBy('orden');
    }

    public function campeonato(): HasOne
    {
        return $this->hasOne(Campeonato::class, 'TEMPORADA_idtemporada', 'idtemporada');
    }
}
