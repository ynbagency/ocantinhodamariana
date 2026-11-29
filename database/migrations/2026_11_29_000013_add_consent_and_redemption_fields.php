<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  // Which consent text the customer actually accepted (RGPD art. 7(1): demonstrable consent).
  Schema::table('customers',function(Blueprint $t){$t->string('consent_version',20)->nullable()->after('consented_at');$t->foreignId('consent_recorded_by')->nullable()->after('consent_version')->constrained('users')->nullOnDelete();});
 }
 public function down():void {Schema::table('customers',function(Blueprint $t){$t->dropConstrainedForeignId('consent_recorded_by');$t->dropColumn('consent_version');});}
};
