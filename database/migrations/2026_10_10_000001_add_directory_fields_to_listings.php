<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listings', function (Blueprint $t) {
            // 'owner' = posted by the owner; 'osm' = imported from OpenStreetMap, not yet claimed.
            $t->string('source', 10)->default('owner')->index()->after('status');
            $t->string('osm_id', 24)->nullable()->unique()->after('source');
            $t->string('website_url')->nullable()->after('facebook_url');

            // Imported places have no owner-confirmed price, phone, or room count yet.
            $t->unsignedInteger('price_min')->nullable()->change();
            $t->string('contact_phone', 30)->nullable()->change();
            $t->unsignedSmallInteger('rooms_available')->nullable()->change();
        });

        Schema::table('listing_photos', function (Blueprint $t) {
            // Photos can be uploaded files (path) or links to an image hosted elsewhere (url).
            $t->string('path')->nullable()->change();
            $t->string('url', 500)->nullable()->after('path');
            $t->string('credit')->nullable()->after('url');
        });
    }

    public function down(): void
    {
        Schema::table('listing_photos', fn (Blueprint $t) => $t->dropColumn(['url', 'credit']));
        Schema::table('listings', fn (Blueprint $t) => $t->dropColumn(['source', 'osm_id', 'website_url']));
    }
};
