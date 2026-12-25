<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Paiements en ligne (Stripe) : option premium ou location acceptée.
// Le numéro de carte n'est jamais enregistré ici, il reste chez Stripe.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paiement', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_utilisateur')->constrained('utilisateur')->restrictOnDelete();
            $table->foreignId('id_objet')->constrained('objet')->restrictOnDelete();
            $table->foreignId('id_reservation')->nullable()->constrained('reservation')->restrictOnDelete();
            $table->enum('type', ['premium', 'reservation']);
            $table->unsignedTinyInteger('duree_jours')->nullable(); // premium seulement
            $table->decimal('montant', 8, 2);
            $table->enum('statut', ['en_attente', 'paye', 'a_rembourser', 'rembourse'])->default('en_attente');
            $table->string('session_stripe')->nullable()->unique();
            $table->string('reference_stripe')->nullable();
            $table->timestamp('date_creation')->useCurrent();
            $table->timestamp('date_paiement')->nullable();
            $table->index(['id_reservation', 'statut']);
        });

        // le premium se paie en ligne : les demandes à valider par l'administration n'existent plus
        Schema::dropIfExists('demande_premium');
    }

    public function down(): void
    {
        Schema::create('demande_premium', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_objet')->constrained('objet')->restrictOnDelete();
            $table->unsignedTinyInteger('duree_jours');
            $table->enum('statut', ['en_attente', 'acceptee', 'refusee'])->default('en_attente');
            $table->timestamp('date_demande')->useCurrent();
            $table->index(['statut', 'id_objet']);
        });

        Schema::dropIfExists('paiement');
    }
};
