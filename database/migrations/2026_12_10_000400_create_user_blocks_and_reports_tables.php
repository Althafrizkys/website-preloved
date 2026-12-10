<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_blocks', function (Blueprint $table) {
            $table->id('block_id');
            $table->foreignId('blocker_id')->constrained('users', 'user_id')->cascadeOnDelete();
            $table->foreignId('blocked_id')->constrained('users', 'user_id')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['blocker_id', 'blocked_id']);
        });

        Schema::create('user_reports', function (Blueprint $table) {
            $table->id('report_id');
            $table->foreignId('reporter_id')->constrained('users', 'user_id')->cascadeOnDelete();
            $table->foreignId('reported_id')->constrained('users', 'user_id')->cascadeOnDelete();
            $table->foreignId('conversation_id')->nullable()->constrained('conversations', 'conversation_id')->nullOnDelete();
            $table->string('reason', 30);
            $table->text('note')->nullable();
            $table->string('status', 20)->default('baru')->index(); // baru | selesai
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_reports');
        Schema::dropIfExists('user_blocks');
    }
};
