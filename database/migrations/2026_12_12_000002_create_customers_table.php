<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->string('name', 160);
            // The name folded by Turkish rules in PHP (Customer::keyFor); compared byte for byte,
            // never by the database collation (plan 0002, R2).
            $table->string('name_key', 160)->collation('utf8mb4_bin');
            $table->timestamps();

            $table->unique(['organization_id', 'name_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
