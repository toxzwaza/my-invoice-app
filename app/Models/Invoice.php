<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_SENT = 'sent';
    public const STATUS_PAID = 'paid';

    protected $fillable = [
        'invoice_no',
        'company_id',
        'estimate_id',
        'issue_date',
        'due_date',
        'title',
        'message',
        'note',
        'tax_rate',
        'status',
        'pdf_path',
        'visible_columns',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'due_date' => 'date',
        'visible_columns' => 'array',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function estimate()
    {
        return $this->belongsTo(Estimate::class);
    }

    public function items()
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('sort');
    }

    public function memos()
    {
        return $this->hasMany(InvoiceMemo::class)->orderByDesc('created_at');
    }
}
