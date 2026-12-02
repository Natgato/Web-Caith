<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', fn (Blueprint $table) => $table->boolean('is_featured')->default(false)->index());
        $ids = DB::table('posts')->where('status', 'published')->whereNotNull('reviewed_at')
            ->where('published_at', '<=', now())->orderBy('sort_order')->orderByDesc('published_at')->limit(3)->pluck('id');
        DB::table('posts')->whereIn('id', $ids)->update(['is_featured' => true]);
    }

    public function down(): void
    {
        Schema::table('posts', fn (Blueprint $table) => $table->dropColumn('is_featured'));
    }
};
