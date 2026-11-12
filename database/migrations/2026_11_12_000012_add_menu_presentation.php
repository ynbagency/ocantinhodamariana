<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Presentation fields for the public menu: a stable slug, the category icon (file in public/assets),
// the "todos os menus incluem…" note, and a price unit for takeaway items sold per kg.
return new class extends Migration {
 public function up():void {
  Schema::table('menu_categories',function(Blueprint $t){
   $t->string('slug',60)->nullable()->unique();
   $t->string('icon',60)->nullable();
   $t->text('note')->nullable();
  });
  Schema::table('menu_items',function(Blueprint $t){$t->string('unit',20)->nullable();});
 }
 public function down():void {
  Schema::table('menu_items',function(Blueprint $t){$t->dropColumn('unit');});
  Schema::table('menu_categories',function(Blueprint $t){$t->dropUnique(['slug']);$t->dropColumn(['slug','icon','note']);});
 }
};
