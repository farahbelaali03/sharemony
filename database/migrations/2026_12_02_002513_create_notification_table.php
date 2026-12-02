<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_utilisateur')->constrained('utilisateur')->cascadeOnDelete();
            $table->string('message');
            $table->string('lien')->nullable();
            $table->boolean('lue')->default(false);
            $table->timestamp('date_envoi')->useCurrent();
            $table->index(['id_utilisateur', 'lue']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification');
    }
};
