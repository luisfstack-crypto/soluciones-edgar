<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $fillable = [
        'user_id',
        'type',
        'amount',
        'recharge_promotion_id',
        'reference_type',
        'reference_id',
        'description',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function rechargePromotion()
    {
        return $this->belongsTo(RechargePromotion::class);
    }

    public function reference()
    {
        return $this->morphTo();
    }
}
