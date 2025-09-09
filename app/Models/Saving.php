<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Saving extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id','user_id','plan_name','plan_type','target_amount',
        'balance','frequency','contribution_amount','status','start_date',
        'end_date','allow_pause','penalty_fee'
    ];

    public function member() {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function tenant() {
        return $this->belongsTo(Tenant::class);
    }
}
