<?php
namespace App\Http\Controllers;
use App\Models\DailyMenu;
use App\Models\MenuCategory;
use App\Models\Publication;
use App\Models\EditorialContent;
use App\Models\MenuItem;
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
 public function home():View{return $this->homeWith($this->todayPublication());}
 // Also renders the backoffice preview, with the draft instead of the published menu.
 public function homeWith(?Publication $publication):View{
  $categories=$this->categories();
  return view('public.home',[
   'publication'=>$publication,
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
 // Bulgária à Mesa: the editorial "bulgaria" pieces the TV shows, as a public page.
 public function bulgaria():View{
  $stories=EditorialContent::live()->where('type','bulgaria')->with('media')->orderByDesc('weight')->latest('id')->take(24)->get();
  return view('public.bulgaria',['feature'=>$stories->first(),'stories'=>$stories->slice(1)->values()]);
 }
 public function categoryPage(string $slug):View{
  $category=$this->category($slug);
  abort_if(!$category||$category->items->isEmpty(),404);
  $others=$this->categories()->reject(fn($c)=>blank($c->slug)||$c->id===$category->id||$c->items->isEmpty())->values();
  return view('public.category',['category'=>$category,'others'=>$others]);
 }
 public function dish(string $slug,MenuItem $item):View{
  $category=$this->category($slug);
  // Only visible dishes, and only under their own category (no alternative URLs).
  abort_if(!$category||!$item->active||$item->menu_category_id!==$category->id,404);
  $item->load('media');
  $publication=$this->todayPublication();
  $today=collect($publication?->payload['items']??[])->filter(fn($i)=>($i['available']??true));
  return view('public.dish',[
   'category'=>$category,'item'=>$item,'publication'=>$publication,
   // On today's menu when the published snapshot references this carta item.
   'isToday'=>$today->contains(fn($i)=>($i['menu_item_id']??null)===$item->id),
   'today'=>$today->values(),
  ]);
 }
 public function sitemap():\Illuminate\Http\Response{
  $urls=collect(['/','/menu','/takeaway','/o-cantinho','/bulgaria-a-mesa','/contactos','/privacidade'])->map(fn($p)=>url($p));
  foreach($this->categories()->filter(fn($c)=>filled($c->slug)&&$c->items->isNotEmpty()) as $c){
   $urls->push(route('public.category',$c->slug));
   foreach($c->items as $i)$urls->push(route('public.dish',[$c->slug,$i->id]));
  }
  return response('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.$urls->map(fn($u)=>'<url><loc>'.e($u).'</loc></url>')->implode('').'</urlset>',200,['Content-Type'=>'application/xml']);
 }
 // Only production is open to search engines: a staging copy must not be indexed.
 public function robots():\Illuminate\Http\Response{
  $body=app()->environment('production')?"User-agent: *\nDisallow: /operacao\nDisallow: /entrar\nDisallow: /encomenda/\n\nSitemap: ".url('/sitemap.xml')."\n":"User-agent: *\nDisallow: /\n";
  return response($body,200,['Content-Type'=>'text/plain; charset=UTF-8']);
 }
 public function contacts():View{return view('public.contacts');}
 public function loyalty():View{return view('pwa.loyalty');}
 public function privacy():View{return view('public.privacy');}
}
