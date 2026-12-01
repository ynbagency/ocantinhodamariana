<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  // Social delivery bookkeeping: the provider's post id, the Instagram media container
  // (re-used on retry so a post is never created twice) and when the send started.
  Schema::table('publication_attempts',function(Blueprint $t){
   $t->string('external_id',100)->nullable()->after('status');
   $t->string('container_id',100)->nullable()->after('external_id');
   $t->timestamp('started_at')->nullable()->after('error');
  });
 }
 public function down():void {Schema::table('publication_attempts',function(Blueprint $t){$t->dropColumn(['external_id','container_id','started_at']);});}
};
