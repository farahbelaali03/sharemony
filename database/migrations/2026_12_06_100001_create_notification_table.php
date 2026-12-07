<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Centre de notifications (EF-21) : une ligne par message automatique envoyé à un membre.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_utilisateur')->constrained('utilisateur')->cascadeOnDelete();
            $table->string('message', 255);
            $table->string('lien', 255)->nullable();
            $table->boolean('lue')->default(false);
            $table->timestamp('date_creation')->useCurrent();
            $table->index(['id_utilisateur', 'lue']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification');
    }
};
