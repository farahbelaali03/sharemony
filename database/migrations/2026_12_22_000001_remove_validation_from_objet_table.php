<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Les annonces sont publiées directement : plus de validation par l'administration.
    // Celles en attente passent en ligne, celles refusées deviennent retirées (l'admin peut les remettre en ligne).
    public function up(): void
    {
        DB::table('objet')->where('statut', 'en_attente')->update(['statut' => 'active']);
        DB::table('objet')->where('statut', 'refusee')->update(['statut' => 'retiree']);

        Schema::table('objet', function (Blueprint $table) {
            $table->enum('statut', ['active', 'archivee', 'retiree'])->default('active')->change();
        });
    }

    public function down(): void
    {
        Schema::table('objet', function (Blueprint $table) {
            $table->enum('statut', ['en_attente', 'active', 'refusee', 'archivee', 'retiree'])->default('active')->change();
        });
    }
};
