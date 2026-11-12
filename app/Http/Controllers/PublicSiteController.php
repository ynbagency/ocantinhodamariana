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
   // Carta preview: grelhados on the left, rápidos + sobremesas on the right; take away gets its own band.
   'grill'=>$categories->firstWhere('slug','grelhados'),
   'side'=>collect(['rapidos','sobremesas'])->map(fn($slug)=>$categories->firstWhere('slug',$slug))->filter(fn($c)=>$c&&$c->items->isNotEmpty())->values(),
   'takeaway'=>$categories->firstWhere('slug','takeaway'),
   'stories'=>EditorialContent::live()->with('media')->take(6)->get(),
  ]);
 }
 public function menu():View{return view('public.menu',['publication'=>$this->todayPublication(),'categories'=>$this->categories()->reject(fn($c)=>$c->slug==='takeaway')]);}
 public function story():View{return view('public.story',['stories'=>EditorialContent::live()->whereIn('type',['bulgaria','mariana'])->with('media')->take(12)->get()]);}
 public function takeaway():View{return view('public.takeaway',['publication'=>$this->todayPublication(),'takeaway'=>$this->category('takeaway')]);}
 public function contacts():View{return view('public.contacts');}
 public function loyalty():View{return view('pwa.loyalty');}
}
