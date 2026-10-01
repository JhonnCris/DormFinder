<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('listings', function (Blueprint $t) {
            $t->timestamp('price_confirmed_at')->nullable()->after('price_max');
        });

        // Existing rows: treat the last edit as the last time the price was confirmed.
        DB::table('listings')->update(['price_confirmed_at' => DB::raw('updated_at')]);

        Schema::create('reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('reason', 20);                  // wrong_price | not_available | wrong_location | scam | other
            $t->text('message')->nullable();
            $t->string('status', 15)->default('open')->index(); // open | resolved | dismissed
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
        Schema::table('listings', fn (Blueprint $t) => $t->dropColumn('price_confirmed_at'));
    }
};
