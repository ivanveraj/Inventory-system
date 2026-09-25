<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistorySalePayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'history_sale_id',
        'payment_method',
        'amount',
    ];

    protected $casts = [
        'amount' => 'float',
    ];

    public function historySale(): BelongsTo
    {
        return $this->belongsTo(HistorySale::class, 'history_sale_id');
    }
}
