<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listings', function (Blueprint $t) {
            // Who vouches for the price: the owner, or a community suggestion an admin approved.
            $t->string('price_source', 10)->nullable()->after('price_confirmed_at');
            // Set when an admin has confirmed (e.g. by phone) that the owner really runs this place.
            $t->timestamp('verified_at')->nullable()->after('status');
        });

        // Students and visitors suggest missing details; an admin approves before anything goes live.
        Schema::create('suggestions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('price_min')->nullable();
            $t->unsignedInteger('price_max')->nullable();
            $t->unsignedSmallInteger('rooms_available')->nullable();
            $t->string('contact_phone', 30)->nullable();
            $t->string('photo_url', 500)->nullable();
            $t->string('photo_credit')->nullable();
            $t->text('note')->nullable();
            $t->string('status', 10)->default('pending')->index(); // pending | approved | rejected
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('suggestions');
        Schema::table('listings', fn (Blueprint $t) => $t->dropColumn(['price_source', 'verified_at']));
    }
};
