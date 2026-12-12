<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Abonnements aux alertes (EF-19) : un membre suit une famille, une ville, ou une famille dans une ville.
// id_categorie vide = toutes les familles ; ville vide = toutes les villes (jamais les deux vides).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('abonnement', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_utilisateur')->constrained('utilisateur')->cascadeOnDelete();
            $table->foreignId('id_categorie')->nullable()->constrained('categorie')->cascadeOnDelete();
            $table->string('ville', 100)->nullable();
            $table->timestamp('date_creation')->useCurrent();
            $table->index(['id_categorie', 'ville']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('abonnement');
    }
};
