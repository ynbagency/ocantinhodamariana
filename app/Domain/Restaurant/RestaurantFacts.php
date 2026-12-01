<?php
namespace App\Domain\Restaurant; use App\Models\RestaurantSetting;
/** Canonical restaurant facts. Registered as a scoped singleton: one query per request. */
class RestaurantFacts {
 public const KEYS=['name','claim','phone','address','postal_code','locality','opening_hours','takeaway_note','daily_menu_note','maps_url','legal_name','nif','privacy_email'];
 /** Facts required before public launch (see docs/PRODUCTION_HANDOFF.md). */
 public const REQUIRED=['phone','address','opening_hours','legal_name','nif','privacy_email'];
 private ?array $cache=null;
 public function all():array{return $this->cache??=RestaurantSetting::whereIn('key',self::KEYS)->pluck('value','key')->all();}
 public function get(string $key,?string $default=null):?string{
  if(in_array($key,self::KEYS,true))return $this->all()[$key]??$default;
  return RestaurantSetting::where('key',$key)->value('value')??$default;
 }
 public function missing():array{return array_values(array_filter(self::REQUIRED,fn($k)=>blank($this->get($k))));}
 public function complete():bool{return $this->missing()===[];}
 public function forget():void{$this->cache=null;}
}
