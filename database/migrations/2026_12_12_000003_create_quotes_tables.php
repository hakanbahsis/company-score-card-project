<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->string('number', 20);
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('sequence');
            $table->string('title', 120);
            $table->string('status', 20);
            $table->date('quoted_on');
            $table->timestamps();

            $table->unique(['organization_id', 'number']);
            $table->index(['organization_id', 'quoted_on', 'sequence']);
        });

        Schema::create('quote_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignId('quote_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('revision');
            $table->unsignedBigInteger('amount'); // kuruş
            $table->text('scope_note')->nullable();
            $table->timestamps();

            $table->unique(['quote_id', 'revision']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quote_revisions');
        Schema::dropIfExists('quotes');
    }
};
