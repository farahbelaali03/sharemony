<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Demande d'option premium (EF-08) : le membre choisit la durée, l'administration accepte ou refuse.
// Le premium (table premium) n'est créé ou prolongé qu'à l'acceptation.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demande_premium', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_objet')->constrained('objet')->restrictOnDelete();
            $table->unsignedTinyInteger('duree_jours');
            $table->enum('statut', ['en_attente', 'acceptee', 'refusee'])->default('en_attente');
            $table->timestamp('date_demande')->useCurrent();
            $table->index(['statut', 'id_objet']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demande_premium');
    }
};
