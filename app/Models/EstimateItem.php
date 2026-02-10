<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EstimateItem extends Model
{
    protected $fillable = [
        'estimate_id',
        'sort',
        'name',
        'description',
        'quantity',
        'unit_price',
        'unit',
    ];

    public function estimate()
    {
        return $this->belongsTo(Estimate::class);
    }
}
