<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Name and price are copied at order time, so later menu changes never alter an order. */
class OrderItem extends Model
{
    public $timestamps = false;
    protected $fillable = ['menu_item_id', 'name', 'unit_price_cents', 'quantity'];
}
