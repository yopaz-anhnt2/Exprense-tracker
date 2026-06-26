<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expense_funds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_group_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type', 20)->default('purpose'); // daily | purpose
            $table->decimal('target_amount', 15, 2)->nullable();
            $table->date('due_date')->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index('expense_group_id');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignId('expense_fund_id')
                ->nullable()
                ->after('expense_group_id')
                ->constrained('expense_funds')
                ->cascadeOnDelete();
        });

        // Backfill: mỗi nhóm hiện có 1 quỹ "Chi tiêu hằng ngày" mặc định,
        // gán toàn bộ giao dịch cũ của nhóm vào quỹ đó.
        foreach (DB::table('expense_groups')->pluck('id') as $groupId) {
            $fundId = DB::table('expense_funds')->insertGetId([
                'expense_group_id' => $groupId,
                'name' => 'Chi tiêu hằng ngày',
                'type' => 'daily',
                'is_default' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('transactions')
                ->where('expense_group_id', $groupId)
                ->update(['expense_fund_id' => $fundId]);
        }
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('expense_fund_id');
        });

        Schema::dropIfExists('expense_funds');
    }
};
