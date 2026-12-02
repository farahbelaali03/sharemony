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
        Schema::create('utilisateur', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('mot_de_passe');
            $table->enum('role', ['client', 'partenaire', 'admin']);
            $table->string('code_2fa')->nullable();
            $table->timestamp('code_2fa_expire')->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamp('date_inscription')->useCurrent();
            $table->string('prenom', 50)->nullable();
            $table->string('surnom', 50);
            $table->string('nom', 100)->nullable();
            $table->string('telephone', 20)->nullable();
            $table->string('adresse')->nullable();
            $table->string('ville', 100)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('utilisateur');
    }
};
