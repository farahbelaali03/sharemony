<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Validation par l'administration : une nouvelle annonce est « en_attente » jusqu'à la décision de l'admin,
    // qui la met en ligne (« active ») ou la refuse (« refusee »).
    public function up(): void
    {
        Schema::table('objet', function (Blueprint $table) {
            $table->enum('statut', ['en_attente', 'active', 'refusee', 'archivee', 'retiree'])->default('active')->change();
        });
    }

    public function down(): void
    {
        DB::table('objet')->whereIn('statut', ['en_attente', 'refusee'])->update(['statut' => 'archivee']);

        Schema::table('objet', function (Blueprint $table) {
            $table->enum('statut', ['active', 'archivee', 'retiree'])->default('active')->change();
        });
    }
};
