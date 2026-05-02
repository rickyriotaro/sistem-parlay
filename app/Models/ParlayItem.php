<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParlayItem extends Model
{
    protected $fillable = [
        'parlay_id', 'prediction_id', 'fixture_id',
        'bet_type', 'bet_pick', 'probability', 'odds', 'status',
    ];

    public function parlay(): BelongsTo
    {
        return $this->belongsTo(Parlay::class);
    }

    public function prediction(): BelongsTo
    {
        return $this->belongsTo(Prediction::class);
    }

    public function fixture(): BelongsTo
    {
        return $this->belongsTo(Fixture::class);
    }
}
