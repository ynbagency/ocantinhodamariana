<?php
namespace App\Providers; use App\Domain\Restaurant\RestaurantFacts; use Illuminate\Support\Facades\View; use Illuminate\Support\ServiceProvider;
class RestaurantViewServiceProvider extends ServiceProvider {
 public function register():void{$this->app->scoped(RestaurantFacts::class);}
 public function boot():void{
  View::composer(['public.*','errors.*'],function($view){
   // Error pages also render when the database is down: they must never throw a second error.
   try{$facts=app(RestaurantFacts::class)->all();}catch(\Throwable){$facts=[];}
   $view->with('restaurantFacts',$facts);
  });
 }
}
