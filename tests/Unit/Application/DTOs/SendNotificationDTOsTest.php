<?php

use App\Application\DTOs\SendNotificationDTO;
use App\Domain\Notification\Channel;

describe('SendNotificationDTO', function () {

    describe('fromArray()', function () {

        it('cria DTO com todos os campos obrigatórios', function () {
            $dto = SendNotificationDTO::fromArray([
                'tenant_id' => 'tenant_001',
                'channel'   => 'email',
                'recipient' => 'teste@exemplo.com.br',
                'message'   => 'Mensagem de teste',
            ]);
            
            expect($dto->tenantId)->toBe('tenant_001')
                ->and($dto->channel)->toBe(Channel::Email)
                ->and($dto->recipient)->toBe('teste@exemplo.com.br')
                ->and($dto->message)->toBe('Mensagem de teste');
        });

        it('cria DTO com campos opcionais nulos quando não informados', function () {
            $dto = SendNotificationDTO::fromArray([
                'tenant_id' => 'tenant_001',
                'channel'   => 'email',
                'recipient' => 'teste@exemplo2.com',
                'message'   => 'Mensagem de teste 2',
            ]);

            expect($dto->subject)->toBeNull()
                ->and($dto->source)->toBeNull()
                ->and($dto->sourceId)->toBeNull()
                ->and($dto->metadata)->toBe([]);
        });

        it('cria DTO com os campos opcionais quando informados', function () {
            $dto = SendNotificationDTO::fromArray([
                'tenant_id' => 'tenant_001',
                'channel'   => 'slack',
                'recipient' => '#geral',
                'message'   => 'Promoção!',
                'subject'   => 'Assunto',
                'source'    => 'salon',
                'source_id' => 'agendamento_123',
                'metadata'  => ['promotion_id' => 'promo_42'],
            ]);

            expect($dto->subject)->toBe('Assunto')
                ->and($dto->source)->toBe('salon')
                ->and($dto->sourceId)->toBe('agendamento_123')
                ->and($dto->metadata)->toBe(['promotion_id' => 'promo_42']);
        });

        it('converte string do channel para enum Channel', function () {
            $dto = SendNotificationDTO::fromArray([
                'tenant_id' => 'tenant_001',
                'channel'   => 'sms',
                'recipient' => '+5511999999999',
                'message'   => 'Mensagem',
            ]);

            expect($dto->channel)->toBeInstanceOf(Channel::class)
                ->and($dto->channel)->toBe(Channel::Sms);
        });

        it('lança exceção para channel inválido', function () {
            expect(fn () => SendNotificationDTO::fromArray([
                'tenant_id' => 'tenant_001',
                'channel'   => 'canal_invalido',
                'recipient' => 'teste@exemplo.com',
                'message'   => 'Mensagem',
            ]))->toThrow(\ValueError::class);
        });

        it('gera idempotency_key automaticamente quando não informada', function () {
            $dto = SendNotificationDTO::fromArray([
                'tenant_id' => 'tenant_001',
                'channel'   => 'email',
                'recipient' => 'teste@exemplo.com',
                'message'   => 'Mensagem',
            ]);

            expect($dto->idempotencyKey)->not->toBeNull()
                ->and(strlen($dto->idempotencyKey))->toBe(64);
        });

        it('usa idempotency_key informada quando presente', function () {
            $dto = SendNotificationDTO::fromArray([
                'tenant_id'       => 'tenant_001',
                'channel'         => 'email',
                'recipient'       => 'teste@exemplo.com',
                'message'         => 'Mensagem',
                'idempotency_key' => 'minha-chave-unica',
            ]);

            expect($dto->idempotencyKey)->toBe('minha-chave-unica');
        });

        it('gera idempotency_key igual para mesmos dados na mesma hora', function () {
            $data = [
                'tenant_id' => 'tenant_001',
                'channel'   => 'email',
                'recipient' => 'teste@exemplo.com',
                'message'   => 'Mensagem',
            ];

            $dto1 = SendNotificationDTO::fromArray($data);
            $dto2 = SendNotificationDTO::fromArray($data);

            expect($dto1->idempotencyKey)->toBe($dto2->idempotencyKey);
        });
    });

});
