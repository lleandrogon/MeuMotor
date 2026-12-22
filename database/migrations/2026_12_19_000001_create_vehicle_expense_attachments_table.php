<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_expense_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_expense_id')->constrained()->cascadeOnDelete();
            $table->string('disk', 50);
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type', 150)->nullable();
            $table->unsignedBigInteger('size');
            $table->timestamps();

            $table->index('vehicle_expense_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_expense_attachments');
    }
};
