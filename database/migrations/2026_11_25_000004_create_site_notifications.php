<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->char('event_key', 64);
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id');
            $table->string('title', 180);
            $table->text('summary');
            $table->string('destination', 2000);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'event_key']);
            $table->index(['user_id', 'read_at', 'created_at']);
            $table->index(['subject_type', 'subject_id']);
        });
        Schema::table('users', fn (Blueprint $table) => $table->timestamp('notifications_started_at')->nullable());
    }

    public function down(): void
    {
        Schema::dropIfExists('site_notifications');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('notifications_started_at'));
    }
};
