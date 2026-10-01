<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('listings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('type', 20)->index();            // dorm | boarding_house | bedspace | apartment
            $t->string('gender_policy', 10)->default('any'); // any | male | female
            $t->text('description')->nullable();
            $t->string('address');
            $t->string('barangay')->nullable();
            $t->decimal('lat', 10, 7);
            $t->decimal('lng', 10, 7);
            $t->string('google_place_id')->nullable();
            $t->unsignedInteger('price_min');
            $t->unsignedInteger('price_max')->nullable();
            $t->unsignedSmallInteger('rooms_available')->default(0);
            $t->string('contact_name')->nullable();
            $t->string('contact_phone', 30);
            $t->string('facebook_url')->nullable();
            $t->text('house_rules')->nullable();
            $t->string('status', 15)->default('pending')->index(); // pending | approved | rejected
            $t->timestamps();

            $t->index(['lat', 'lng']);
        });

        Schema::create('amenities', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
        });

        Schema::create('amenity_listing', function (Blueprint $t) {
            $t->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $t->foreignId('amenity_id')->constrained()->cascadeOnDelete();
            $t->primary(['listing_id', 'amenity_id']);
        });

        Schema::create('listing_photos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $t->string('path');
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('rating');
            $t->text('comment')->nullable();
            $t->timestamps();
            $t->unique(['listing_id', 'user_id']);
        });

        Schema::create('favorites', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $t->timestamps();
            $t->primary(['user_id', 'listing_id']);
        });
    }

    public function down(): void
    {
        foreach (['favorites', 'reviews', 'listing_photos', 'amenity_listing', 'amenities', 'listings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
