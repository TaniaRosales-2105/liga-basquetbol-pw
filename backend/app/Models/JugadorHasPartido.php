<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JugadorHasPartido extends Model
{
    protected $table = 'jugador_has_partido';
    protected $primaryKey = 'idjugador_partido';
    public $timestamps = false;

    protected $fillable = [
        'JUGADOR_idjugador',
        'PARTIDO_idpartido',
        'puntos',
        'rebotes',
        'asistencias',
        'faltas',
    ];

    protected $casts = [
        'JUGADOR_idjugador' => 'integer',
        'PARTIDO_idpartido' => 'integer',
        'puntos' => 'integer',
        'rebotes' => 'integer',
        'asistencias' => 'integer',
        'faltas' => 'integer',
    ];

    public function jugador(): BelongsTo
    {
        return $this->belongsTo(Jugador::class, 'JUGADOR_idjugador', 'idjugador');
    }

    public function partido(): BelongsTo
    {
        return $this->belongsTo(Partido::class, 'PARTIDO_idpartido', 'idpartido');
    }
}
