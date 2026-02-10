<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    protected $fillable = [
        'invoice_id',
        'sort',
        'name',
        'description',
        'quantity',
        'unit_price',
        'unit',
    ];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }
}
