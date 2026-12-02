<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('abonnement', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_client')->constrained('utilisateur')->restrictOnDelete();
            $table->foreignId('id_categorie')->nullable()->constrained('categorie')->restrictOnDelete();
            $table->string('ville', 100)->nullable();
            $table->unique(['id_client', 'id_categorie', 'ville']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('abonnement');
    }
};
