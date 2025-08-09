<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('message_logs', function (Blueprint $table) {
            $table->id();
            $table->text('numbers'); // Poderia ser normalizado em uma tabela separada
            $table->text('message');
            $table->integer('success_count')->default(0);
            $table->integer('failure_count')->default(0);
            $table->json('details')->nullable(); // Para armazenar detalhes de cada envio
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('message_logs');
    }
};
