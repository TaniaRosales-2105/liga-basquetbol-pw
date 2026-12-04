<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartidoHasArbitro extends Model
{
    protected $table = 'partido_has_arbitro';
    protected $primaryKey = 'idpartido_arbitro';
    public $timestamps = false;

    protected $fillable = [
        'PARTIDO_idpartido',
        'ARBITRO_idarbitro',
        'funcion',
    ];

    protected $casts = [
        'PARTIDO_idpartido' => 'integer',
        'ARBITRO_idarbitro' => 'integer',
    ];

    public function partido(): BelongsTo
    {
        return $this->belongsTo(Partido::class, 'PARTIDO_idpartido', 'idpartido');
    }

    public function arbitro(): BelongsTo
    {
        return $this->belongsTo(Arbitro::class, 'ARBITRO_idarbitro', 'idarbitro');
    }
}
