<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->unsignedTinyInteger('shelf_columns')->default(1);
            $table->unsignedTinyInteger('shelf_rows')->default(1);
            $table->unsignedInteger('sort_order')->default(0)->index();
        });
        $sizes = [[2, 2], [2, 1], [1, 2], [2, 1], [1, 1], [1, 1]];
        foreach (DB::table('posts')->orderByDesc('published_at')->orderByDesc('id')->get(['id']) as $index => $post) {
            [$columns, $rows] = $sizes[$index % count($sizes)];
            DB::table('posts')->where('id', $post->id)->update(['shelf_columns' => $columns, 'shelf_rows' => $rows, 'sort_order' => $index + 1]);
        }
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropIndex(['sort_order']);
            $table->dropColumn(['shelf_columns', 'shelf_rows', 'sort_order']);
        });
    }
};
