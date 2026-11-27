<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $t) {
            // True when the reviewer messaged this place through Dorm Finder before reviewing it.
            $t->boolean('verified')->default(false)->after('comment');
        });

        // A trail of admin decisions: who approved, rejected or verified what.
        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action', 40)->index();
            $t->string('subject_type', 20)->nullable();
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->string('summary');
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::table('reviews', fn (Blueprint $t) => $t->dropColumn('verified'));
    }
};
