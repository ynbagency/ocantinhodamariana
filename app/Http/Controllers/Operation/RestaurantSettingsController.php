<?php
namespace App\Http\Controllers\Operation;
use App\Domain\Operations\Audit; use App\Domain\Restaurant\RestaurantFacts; use App\Models\RestaurantSetting; use Illuminate\Http\Request; use Illuminate\Http\RedirectResponse; use Illuminate\View\View;
class RestaurantSettingsController {
 public function edit(RestaurantFacts $facts):View{return view('operation.settings',['facts'=>$facts->all(),'missing'=>$facts->missing()]);}
 public function update(Request $r,Audit $audit,RestaurantFacts $facts):RedirectResponse{
  $d=$r->validate([
   'name'=>'required|string|max:120','claim'=>'nullable|string|max:180','phone'=>'nullable|string|max:40',
   'address'=>'nullable|string|max:255','postal_code'=>'nullable|string|max:20','locality'=>'nullable|string|max:120',
   'opening_hours'=>'nullable|string|max:1000','takeaway_note'=>'nullable|string|max:500','daily_menu_note'=>'nullable|string|max:80',
   // https only: the value is rendered into public href attributes (no javascript:/data: URLs).
   'maps_url'=>'nullable|url:https|max:500',
   'legal_name'=>'nullable|string|max:160','nif'=>['nullable','regex:/^\d{9}$/'],'privacy_email'=>'nullable|email|max:255',
  ],['maps_url.url'=>'O link do mapa tem de começar por https://.','nif.regex'=>'O NIF tem 9 dígitos.']);
  foreach($d as $k=>$v)RestaurantSetting::updateOrCreate(['key'=>$k],['value'=>$v,'public'=>true]);
  $facts->forget();
  $audit->write('restaurant.settings.updated',null,['keys'=>array_keys($d)],$r);
  return back()->with('status','Dados do restaurante atualizados.');
 }
}
