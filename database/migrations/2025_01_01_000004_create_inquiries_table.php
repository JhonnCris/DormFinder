<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('inquiries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // null = guest
            $t->string('name', 100);
            $t->string('phone', 30);
            $t->string('email', 150)->nullable();
            $t->text('message');
            $t->date('visit_date')->nullable();
            $t->date('move_in_date')->nullable();
            $t->string('status', 15)->default('new')->index(); // new | contacted | closed
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inquiries');
    }
};
