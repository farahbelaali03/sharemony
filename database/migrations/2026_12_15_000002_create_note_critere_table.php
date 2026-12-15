<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Note de 1 à 5 donnée par le client à un critère, dans le cadre d'un avis.
    public function up(): void
    {
        Schema::create('note_critere', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_avis')->constrained('avis')->restrictOnDelete();
            $table->foreignId('id_critere')->constrained('critere')->restrictOnDelete();
            $table->unsignedTinyInteger('note');
            $table->unique(['id_avis', 'id_critere']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('note_critere');
    }
};
