<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fund_plan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_fund_id')->constrained()->cascadeOnDelete();
            $table->string('title', 160);                 // ngày này làm gì
            $table->date('plan_date')->nullable();        // ngày dự kiến
            $table->decimal('estimated_amount', 15, 2)->nullable(); // tiền dự kiến tiêu
            $table->string('note', 1000)->nullable();
            $table->boolean('is_done')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index('expense_fund_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fund_plan_items');
    }
};
