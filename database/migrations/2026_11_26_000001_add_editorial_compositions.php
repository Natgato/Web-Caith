<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach (['pages', 'posts', 'testimonials'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->json('editorial_layout')->nullable();
            });
        }
        Schema::create('editorial_assets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('path'); $t->string('mime'); $t->string('alt', 250);
            $t->unsignedInteger('width'); $t->unsignedInteger('height');
            $t->timestamps();
        });
        Schema::create('editorial_versions', function (Blueprint $t) {
            $t->id(); $t->string('record_type', 40); $t->unsignedBigInteger('record_id');
            $t->string('event', 30); $t->string('checksum', 64); $t->json('document');
            $t->foreignId('user_id')->constrained(); $t->timestamp('created_at');
            $t->index(['record_type', 'record_id']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('editorial_versions'); Schema::dropIfExists('editorial_assets');
        foreach (['pages', 'posts', 'testimonials'] as $table) Schema::table($table, fn (Blueprint $t) => $t->dropColumn('editorial_layout'));
    }
};
