<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Partido extends Model
{
    protected $table = 'partido';
    protected $primaryKey = 'idpartido';
    public $timestamps = false;

    protected $fillable = [
        'fecha_hora',
        'tipo',
        'estado',
        'TEMPORADA_idtemporada',
        'JORNADA_idjornada',
        'CANCHA_idcancha',
        'EQUIPO_idequipo_local',
        'EQUIPO_idequipo_visitante',
    ];

    protected $casts = [
        'TEMPORADA_idtemporada' => 'integer',
        'JORNADA_idjornada' => 'integer',
        'CANCHA_idcancha' => 'integer',
        'EQUIPO_idequipo_local' => 'integer',
        'EQUIPO_idequipo_visitante' => 'integer',
    ];

    public function temporada(): BelongsTo
    {
        return $this->belongsTo(Temporada::class, 'TEMPORADA_idtemporada', 'idtemporada');
    }

    public function jornada(): BelongsTo
    {
        return $this->belongsTo(Jornada::class, 'JORNADA_idjornada', 'idjornada');
    }

    public function cancha(): BelongsTo
    {
        return $this->belongsTo(Cancha::class, 'CANCHA_idcancha', 'idcancha');
    }

    public function equipoLocal(): BelongsTo
    {
        return $this->belongsTo(Equipo::class, 'EQUIPO_idequipo_local', 'idequipo');
    }

    public function equipoVisitante(): BelongsTo
    {
        return $this->belongsTo(Equipo::class, 'EQUIPO_idequipo_visitante', 'idequipo');
    }

    public function resultado(): HasOne
    {
        return $this->hasOne(Resultado::class, 'PARTIDO_idpartido', 'idpartido');
    }

    public function arbitrosAsignados(): HasMany
    {
        return $this->hasMany(PartidoHasArbitro::class, 'PARTIDO_idpartido', 'idpartido');
    }

    public function estadisticas(): HasMany
    {
        return $this->hasMany(JugadorHasPartido::class, 'PARTIDO_idpartido', 'idpartido');
    }

    public function enfrentamientoPlayoff(): HasOne
    {
        return $this->hasOne(EnfrentamientoPlayoff::class, 'PARTIDO_idpartido', 'idpartido');
    }
}
