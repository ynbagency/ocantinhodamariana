<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class MenuItem extends Model {
 protected $fillable=['menu_category_id','name','description','price_cents','allergens','media_asset_id','active','unit','orderable','sold_out_on'];
 protected function casts():array{return ['active'=>'boolean','orderable'=>'boolean','sold_out_on'=>'date','allergens'=>'array'];}
 public function category(){return $this->belongsTo(MenuCategory::class,'menu_category_id');}
 public function media(){return $this->belongsTo(MediaAsset::class,'media_asset_id');}
 public function scopeVisible($q){return $q->where('active',true)->whereHas('category',fn($q)=>$q->where('active',true));}
}
