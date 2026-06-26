<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->foreignId('expense_group_id')
                ->nullable()
                ->after('user_id')
                ->constrained()
                ->nullOnDelete();
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignId('expense_group_id')
                ->nullable()
                ->after('user_id')
                ->constrained()
                ->nullOnDelete();
        });

        DB::table('expense_groups')->orderBy('id')->chunkById(100, function ($groups): void {
            foreach ($groups as $group) {
                DB::table('categories')
                    ->where('user_id', $group->owner_id)
                    ->whereNull('expense_group_id')
                    ->update(['expense_group_id' => $group->id]);

                DB::table('transactions')
                    ->where('user_id', $group->owner_id)
                    ->whereNull('expense_group_id')
                    ->update(['expense_group_id' => $group->id]);
            }
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->index(['expense_group_id', 'type']);
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->index(['expense_group_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex(['expense_group_id', 'date']);
            $table->dropConstrainedForeignId('expense_group_id');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex(['expense_group_id', 'type']);
            $table->dropConstrainedForeignId('expense_group_id');
        });
    }
};
