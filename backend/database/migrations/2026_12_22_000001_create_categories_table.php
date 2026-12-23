<?php

use App\Enums\TransactionType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('type', array_column(TransactionType::cases(), 'value'));
            $table->string('name', 50);
            $table->string('color', 7);
            $table->timestamps();

            $table->unique(['user_id', 'type', 'name']);
            // Chave de referência para garantir o mesmo usuário e tipo na transação.
            $table->unique(['id', 'user_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
