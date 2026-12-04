<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JugadorHasEquipo extends Model
{
    protected $table = 'jugador_has_equipo';
    protected $primaryKey = 'idjugador_equipo';
    public $timestamps = false;

    protected $fillable = [
        'JUGADOR_idjugador',
        'EQUIPO_idequipo',
        'TEMPORADA_idtemporada',
        'numero_camiseta',
        'posicion',
        'fecha_alta',
        'fecha_baja',
    ];

    protected $casts = [
        'JUGADOR_idjugador' => 'integer',
        'EQUIPO_idequipo' => 'integer',
        'TEMPORADA_idtemporada' => 'integer',
        'numero_camiseta' => 'integer',
    ];

    public function jugador(): BelongsTo
    {
        return $this->belongsTo(Jugador::class, 'JUGADOR_idjugador', 'idjugador');
    }

    public function equipo(): BelongsTo
    {
        return $this->belongsTo(Equipo::class, 'EQUIPO_idequipo', 'idequipo');
    }

    public function temporada(): BelongsTo
    {
        return $this->belongsTo(Temporada::class, 'TEMPORADA_idtemporada', 'idtemporada');
    }
}
