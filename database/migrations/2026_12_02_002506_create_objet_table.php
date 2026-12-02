<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('objet', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_partenaire')->constrained('utilisateur')->restrictOnDelete();
            $table->foreignId('id_categorie')->constrained('categorie')->restrictOnDelete();
            $table->string('titre', 150);
            $table->string('marque', 100)->nullable();
            $table->text('description');
            $table->enum('etat', ['neuf', 'tres_bon', 'bon', 'use']);
            $table->decimal('prix_jour', 8, 2);
            $table->decimal('caution', 8, 2)->default(0);
            $table->decimal('frais_livraison', 8, 2)->default(0);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('ville', 100);
            $table->date('date_debut_dispo');
            $table->date('date_fin_dispo');
            $table->boolean('livraison_possible')->default(false);
            $table->enum('statut', ['active', 'archivee', 'retiree'])->default('active');
            $table->timestamp('date_creation')->useCurrent();
            $table->index(['ville', 'statut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('objet');
    }
};
