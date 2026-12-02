<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('avis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_reservation')->constrained('reservation')->restrictOnDelete();
            $table->foreignId('id_auteur')->constrained('utilisateur')->restrictOnDelete();
            $table->enum('type', ['client_vers_partenaire', 'partenaire_vers_client']);
            $table->unsignedTinyInteger('note_etat')->nullable();
            $table->unsignedTinyInteger('note_sympathie');
            $table->text('commentaire')->nullable();
            $table->boolean('publie')->default(false);
            $table->timestamp('date_avis')->useCurrent();
            $table->unique(['id_reservation', 'id_auteur']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('avis');
    }
};
