<?php
namespace App\Http\Controllers;
use App\Models\DailyMenu;
use App\Models\MenuCategory;
use App\Models\Publication;
use App\Models\EditorialContent;
use Illuminate\View\View;
class PublicSiteController {
 private function todayPublication(){
  $m=DailyMenu::whereDate('service_date',today())->first();
  return $m?Publication::where('daily_menu_id',$m->id)->where('status','published')->latest('version')->first():null;
 }
 // Active categories with their active items, in carta order (position, then insertion order).
 private function categories(){
  return MenuCategory::where('active',true)->with(['items'=>fn($q)=>$q->where('active',true)->with('media')->orderBy('id')])->orderBy('position')->orderBy('name')->get();
 }
 private function category(string $slug){
  return $this->categories()->firstWhere('slug',$slug);
 }
 public function home():View{
  $categories=$this->categories();
  return view('public.home',[
   'publication'=>$this->todayPublication(),
   // Carta preview as tabs (one per section, in carta order); take away gets its own band.
   // Only carta sections with a slug (the tab/panel ids need it); backoffice-only categories stay on /menu.
   'tabs'=>$categories->reject(fn($c)=>blank($c->slug)||in_array($c->slug,['takeaway','menus-takeaway'],true)||$c->items->isEmpty())->values(),
   'takeaway'=>$categories->firstWhere('slug','takeaway'),
   'stories'=>EditorialContent::live()->with('media')->take(6)->get(),
  ]);
 }
 public function menu():View{return view('public.menu',['publication'=>$this->todayPublication(),'categories'=>$this->categories()->reject(fn($c)=>in_array($c->slug,['takeaway','menus-takeaway'],true))]);}
 public function story():View{return view('public.story',['stories'=>EditorialContent::live()->whereIn('type',['bulgaria','mariana'])->with('media')->take(12)->get()]);}
 public function takeaway():View{return view('public.takeaway',['publication'=>$this->todayPublication(),'takeaway'=>$this->category('takeaway'),'takeawayMenus'=>$this->category('menus-takeaway')]);}
 public function contacts():View{return view('public.contacts');}
 public function loyalty():View{return view('pwa.loyalty');}
 public function privacy():View{return view('public.privacy');}
}
