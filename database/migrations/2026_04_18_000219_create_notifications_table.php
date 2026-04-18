<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            // Identificação
            $table->uuid('id')->primary();
            $table->string('tenant_id', 50)->index();
            $table->string('channel', 20);
            $table->text('recipient');
            $table->text('message');

            // Status
            $table->string('status', 20)->default('pending')->index();
            $table->integer('attempts')->default(0);
            $table->text('error_message')->nullable();

            // Idempotência — evita processamento duplicado
            $table->string('idempotency_key', 64)->unique();

            // ID externo do canal (WhatsApp message_id, Slack ts, etc)
            $table->string('external_id')->nullable();

            // Origem da notificação
            $table->string('source', 50)->nullable();
            $table->string('source_id', 50)->nullable();

            // Dados extras em JSON
            $table->jsonb('metadata')->nullable();

            // Timestamps de ciclo de vida
            $table->timestampTz('created_at')->useCurrent();
            $table->timestampTz('sent_at')->nullable();
            $table->timestampTz('failed_at')->nullable();
            $table->timestampTz('delivered_at')->nullable();
            $table->timestampTz('read_at')->nullable();

            // Índices para buscas frequentes
            $table->index(['tenant_id', 'channel']);
            $table->index(['tenant_id', 'status']);
            $table->index('recipient');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
