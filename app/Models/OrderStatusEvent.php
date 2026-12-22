<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderStatusEvent extends Model
{
    public const UPDATED_AT = null;
    protected $fillable = ['status', 'user_id'];
}
