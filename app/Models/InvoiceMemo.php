<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceMemo extends Model
{
    protected $fillable = ['invoice_id', 'body'];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }
}
