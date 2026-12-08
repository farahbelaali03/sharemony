<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Messagerie entre un membre et le propriétaire, au sujet d'une annonce (EF-20).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_objet')->constrained('objet')->restrictOnDelete();
            $table->foreignId('id_expediteur')->constrained('utilisateur')->restrictOnDelete();
            $table->foreignId('id_destinataire')->constrained('utilisateur')->restrictOnDelete();
            $table->text('contenu');
            $table->boolean('lu')->default(false);
            $table->timestamp('date_envoi')->useCurrent();
            $table->index(['id_destinataire', 'lu']);
            $table->index(['id_objet', 'id_expediteur', 'id_destinataire']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message');
    }
};
