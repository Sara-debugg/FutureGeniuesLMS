<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = ['user_id', 'course_id', 'plan_id', 'amount', 'currency', 'provider', 'status', 'reference', 'billing_cycle', 'receipt_path', 'transaction_reference', 'gateway_session_id', 'review_note'];

    protected $casts = ['amount' => 'decimal:2'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }
}
