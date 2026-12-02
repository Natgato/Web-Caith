<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('editorial_asset_links', function(Blueprint $t) {
            $t->foreignId('asset_id')->constrained('editorial_assets')->cascadeOnDelete();
            $t->string('record_type',40);$t->unsignedBigInteger('record_id');
            $t->unique(['asset_id','record_type','record_id']);$t->index(['record_type','record_id']);
        });
    }
    public function down(): void { Schema::dropIfExists('editorial_asset_links'); }
};
