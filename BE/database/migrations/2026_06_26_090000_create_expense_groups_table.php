<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expense_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->string('invite_code', 8)->unique();
            $table->timestamps();
        });

        Schema::create('expense_group_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['expense_group_id', 'user_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('current_expense_group_id')
                ->nullable()
                ->after('password')
                ->constrained('expense_groups')
                ->nullOnDelete();
        });

        $now = now();
        $users = DB::table('users')->select('id', 'name')->get();

        foreach ($users as $user) {
            do {
                $inviteCode = Str::upper(Str::random(8));
            } while (DB::table('expense_groups')->where('invite_code', $inviteCode)->exists());

            $groupId = DB::table('expense_groups')->insertGetId([
                'owner_id' => $user->id,
                'name' => "Sổ riêng của {$user->name}",
                'invite_code' => $inviteCode,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('expense_group_user')->insert([
                'expense_group_id' => $groupId,
                'user_id' => $user->id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('users')
                ->where('id', $user->id)
                ->update(['current_expense_group_id' => $groupId]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('current_expense_group_id');
        });

        Schema::dropIfExists('expense_group_user');
        Schema::dropIfExists('expense_groups');
    }
};
