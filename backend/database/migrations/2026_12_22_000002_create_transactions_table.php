<?php

use App\Enums\TransactionType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('type', array_column(TransactionType::cases(), 'value'));
            $table->foreignId('category_id');
            $table->unsignedInteger('amount_cents');
            $table->string('description', 120);
            $table->date('occurred_on');
            $table->timestamps();

            $table->foreign(['category_id', 'user_id', 'type'])
                ->references(['id', 'user_id', 'type'])->on('categories')
                ->restrictOnDelete();
            $table->index(['user_id', 'occurred_on']);
            $table->index(['user_id', 'category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
