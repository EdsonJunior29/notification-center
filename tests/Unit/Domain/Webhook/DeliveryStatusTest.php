<?php

use App\Domain\Webhook\DeliveryStatus;

describe('DeliveryStatus', function () {

    /**
     * Testamos os valores do enum — garantimos que ninguém muda
     * acidentalmente 'delivered' para 'delivery', quebrando webhooks.
     */
    describe('cases', function () {

        it('possui o case Sent com valor "sent"', function () {
            expect(DeliveryStatus::Sent->value)->toBe('sent');
        });

        it('possui o case Delivered com valor "delivered"', function () {
            expect(DeliveryStatus::Delivered->value)->toBe('delivered');
        });

        it('possui o case Read com valor "read"', function () {
            expect(DeliveryStatus::Read->value)->toBe('read');
        });

        it('possui o case Failed com valor "failed"', function () {
            expect(DeliveryStatus::Failed->value)->toBe('failed');
        });

        it('possui o case Unknown com valor "unknown"', function () {
            expect(DeliveryStatus::Unknown->value)->toBe('unknown');
        });
    });

    /**
     * fromString() é o método que normaliza status vindos de webhooks externos.
     * Cada canal usa termos diferentes — este método traduz tudo para o nosso enum.
     *
     * O comportamento seguro (retornar Unknown em vez de lançar exceção)
     * é intencional: webhooks externos podem enviar valores inesperados
     * e o sistema não pode quebrar por isso.
     */
    describe('fromString()', function () {

        it('retorna Sent para a string "sent"', function () {
            expect(DeliveryStatus::fromString('sent'))->toBe(DeliveryStatus::Sent);
        });

        it('retorna Delivered para a string "delivered"', function () {
            expect(DeliveryStatus::fromString('delivered'))->toBe(DeliveryStatus::Delivered);
        });

        it('retorna Read para a string "read"', function () {
            expect(DeliveryStatus::fromString('read'))->toBe(DeliveryStatus::Read);
        });

        it('retorna Failed para a string "failed"', function () {
            expect(DeliveryStatus::fromString('failed'))->toBe(DeliveryStatus::Failed);
        });

        /**
         * Comportamento defensivo: status desconhecido não quebra o sistema.
         * Isso protege contra novos status que canais externos podem adicionar.
         */
        it('retorna Unknown para string não mapeada', function () {
            expect(DeliveryStatus::fromString('status_inexistente'))->toBe(DeliveryStatus::Unknown);
        });

        it('retorna Unknown para string vazia', function () {
            expect(DeliveryStatus::fromString(''))->toBe(DeliveryStatus::Unknown);
        });

        it('retorna Unknown para status com capitalização diferente', function () {
            // O enum é case-sensitive — "Delivered" ≠ "delivered"
            expect(DeliveryStatus::fromString('Delivered'))->toBe(DeliveryStatus::Unknown);
        });
    });

    /**
     * label() é usado para exibir o status em português para o usuário.
     * Testamos todos os cases para garantir que nenhum ficou sem label.
     */
    describe('label()', function () {

        it('retorna "Enviado" para Sent', function () {
            expect(DeliveryStatus::Sent->label())->toBe('Enviado');
        });

        it('retorna "Entregue ao dispositivo" para Delivered', function () {
            expect(DeliveryStatus::Delivered->label())->toBe('Entregue ao dispositivo');
        });

        it('retorna "Lido pelo usuário" para Read', function () {
            expect(DeliveryStatus::Read->label())->toBe('Lido pelo usuário');
        });

        it('retorna "Falha na entrega" para Failed', function () {
            expect(DeliveryStatus::Failed->label())->toBe('Falha na entrega');
        });

        it('retorna "Desconecido" para Unknown', function () {
            expect(DeliveryStatus::Unknown->label())->toBe('Desconecido');
        });
    });
});
