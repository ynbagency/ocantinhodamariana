<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Description of the photo for screen readers (WCAG 1.1.1). Empty means "use the dish or story title".
return new class extends Migration {
    public function up(): void
    {
        Schema::table('media_assets', function (Blueprint $t) { $t->string('alt_text', 160)->nullable()->after('title'); });
    }

    public function down(): void
    {
        Schema::table('media_assets', function (Blueprint $t) { $t->dropColumn('alt_text'); });
    }
};
