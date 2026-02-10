<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EstimateMemo extends Model
{
    protected $fillable = ['estimate_id', 'body'];

    public function estimate()
    {
        return $this->belongsTo(Estimate::class);
    }
}
