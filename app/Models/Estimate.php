<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Estimate extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_SENT = 'sent';

    protected $fillable = [
        'estimate_no',
        'company_id',
        'issue_date',
        'valid_until',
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
        'valid_until' => 'date',
        'visible_columns' => 'array',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function items()
    {
        return $this->hasMany(EstimateItem::class)->orderBy('sort');
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function memos()
    {
        return $this->hasMany(EstimateMemo::class)->orderByDesc('created_at');
    }
}
