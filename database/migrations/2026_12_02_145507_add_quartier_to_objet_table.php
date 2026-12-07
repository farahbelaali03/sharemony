<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // quartier de l'objet (maquette « Publier une annonce »), facultatif
    public function up(): void
    {
        Schema::table('objet', function (Blueprint $table) {
            $table->string('quartier', 100)->nullable()->after('ville');
        });
    }

    public function down(): void
    {
        Schema::table('objet', function (Blueprint $table) {
            $table->dropColumn('quartier');
        });
    }
};
