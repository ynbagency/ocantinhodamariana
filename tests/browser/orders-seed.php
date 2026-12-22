<?php
require __DIR__.'/seed.php';
Illuminate\Support\Facades\Schema::create('cache',function($t){$t->string('key')->primary();$t->mediumText('value');$t->integer('expiration');});
$c=App\Models\MenuCategory::create(['name'=>'Menus Take Away','slug'=>'menus-takeaway','note'=>'Incluem 3 acompanhamentos à escolha.']);
foreach([['Frango no churrasco',900],['Grelhada mista',1100],['Costeleta com ovo',1000]] as [$name,$price])App\Models\MenuItem::create(['menu_category_id'=>$c->id,'name'=>$name,'price_cents'=>$price,'orderable'=>true]);
app(App\Domain\Ordering\OrderSettings::class)->save(['enabled'=>true,'windows'=>[['00:00','23:59']],'interval'=>10,'capacity'=>4,'lead'=>0,'timeout'=>5]);
