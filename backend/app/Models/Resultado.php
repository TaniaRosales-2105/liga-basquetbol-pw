<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Resultado extends Model
{
    protected $table = 'resultado';
    protected $primaryKey = 'idresultado';
    public $timestamps = false;

    protected $fillable = [
        'puntos_local',
        'puntos_visitante',
        'fecha_registro',
        'PARTIDO_idpartido',
    ];

    protected $casts = [
        'puntos_local' => 'integer',
        'puntos_visitante' => 'integer',
        'PARTIDO_idpartido' => 'integer',
    ];

    public function partido(): BelongsTo
    {
        return $this->belongsTo(Partido::class, 'PARTIDO_idpartido', 'idpartido');
    }
}
