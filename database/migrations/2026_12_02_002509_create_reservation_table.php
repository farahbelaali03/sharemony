<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservation', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_objet')->constrained('objet')->restrictOnDelete();
            $table->foreignId('id_client')->constrained('utilisateur')->restrictOnDelete();
            $table->date('date_debut');
            $table->date('date_fin');
            $table->decimal('prix_total', 8, 2);
            $table->boolean('livraison')->default(false);
            $table->string('adresse_livraison')->nullable();
            $table->enum('statut', ['en_attente', 'confirmee', 'refusee', 'annulee', 'terminee'])
                ->default('en_attente');
            $table->index(['id_objet', 'statut', 'date_debut', 'date_fin']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservation');
    }
};
