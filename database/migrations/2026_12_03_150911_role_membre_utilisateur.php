<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Un même compte peut louer et publier : client et partenaire deviennent « membre ».
    public function up(): void
    {
        Schema::table('utilisateur', function (Blueprint $table) {
            $table->enum('role', ['client', 'partenaire', 'membre', 'admin'])->change();
        });

        DB::table('utilisateur')->whereIn('role', ['client', 'partenaire'])->update(['role' => 'membre']);

        Schema::table('utilisateur', function (Blueprint $table) {
            $table->enum('role', ['membre', 'admin'])->default('membre')->change();
        });
    }

    // Retour arrière : un membre qui a des annonces redevient partenaire, les autres clients.
    public function down(): void
    {
        Schema::table('utilisateur', function (Blueprint $table) {
            $table->enum('role', ['client', 'partenaire', 'membre', 'admin'])->change();
        });

        DB::table('utilisateur')->where('role', 'membre')
            ->whereIn('id', DB::table('objet')->select('id_partenaire'))
            ->update(['role' => 'partenaire']);
        DB::table('utilisateur')->where('role', 'membre')->update(['role' => 'client']);

        Schema::table('utilisateur', function (Blueprint $table) {
            $table->enum('role', ['client', 'partenaire', 'admin'])->change();
        });
    }
};