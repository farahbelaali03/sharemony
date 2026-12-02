<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('photo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_objet')->constrained('objet')->restrictOnDelete();
            $table->string('chemin');
            $table->unsignedTinyInteger('ordre');
            $table->unique(['id_objet', 'ordre']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('photo');
    }
};
