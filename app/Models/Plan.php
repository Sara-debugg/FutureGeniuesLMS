<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $fillable = ['name', 'monthly_price', 'yearly_price', 'features'];

    protected $casts = ['features' => 'array', 'monthly_price' => 'decimal:2', 'yearly_price' => 'decimal:2'];
}
