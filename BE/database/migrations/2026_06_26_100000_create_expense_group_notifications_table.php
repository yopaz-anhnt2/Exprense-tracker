<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expense_group_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 60);
            $table->string('title');
            $table->text('message');
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->index(['expense_group_id', 'id']);
        });

        Schema::create('expense_group_notification_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_group_notification_id')
                ->constrained('expense_group_notifications', indexName: 'egn_user_notif_fk')
                ->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->unique(['expense_group_notification_id', 'user_id'], 'egn_user_unique');
            $table->index(['user_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expense_group_notification_user');
        Schema::dropIfExists('expense_group_notifications');
    }
};
