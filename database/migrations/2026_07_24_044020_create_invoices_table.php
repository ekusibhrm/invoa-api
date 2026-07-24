<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('number')->unique();
            $table->string('type', 20); // estimate | invoice
            $table->string('status', 20)->default('draft');
            $table->string('subject')->nullable();
            $table->date('issue_date');
            $table->date('due_date')->nullable();
            $table->decimal('tax_rate', 5, 2)->default(10.00);
            $table->decimal('subtotal', 12, 0)->default(0);
            $table->decimal('tax_amount', 12, 0)->default(0);
            $table->decimal('total', 12, 0)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
