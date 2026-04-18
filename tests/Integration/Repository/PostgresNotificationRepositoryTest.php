<?php

use App\Domain\Notification\Channel;
use App\Domain\Notification\Notification;
use App\Domain\Notification\NotificationCreateData;
use App\Infrastructure\Repository\PostgresNotificationRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

/**
 * Testes de Integração — PostgresNotificationRepository
 *
 * Diferente dos testes unitários (que mockam tudo), aqui testamos
 * a classe contra um banco de dados real (SQLite em memória).
 *
 * RefreshDatabase garante que as migrations rodam antes de cada teste
 * e o banco é limpo depois — cada teste começa do zero.
 *
 * Isso valida que:
 * - As queries SQL estão corretas
 * - O mapeamento entre entidade e banco está certo
 * - A migration está consistente com o código
 */
uses(RefreshDatabase::class);

// Helper — cria notificação com idempotency_key única para evitar conflito entre testes
function makeRepoNotification(array $overrides = []): Notification
{
    return Notification::create(new NotificationCreateData(
        tenantId:       $overrides['tenantId']       ?? 'tenant_001',
        channel:        $overrides['channel']        ?? Channel::Email,
        recipient:      $overrides['recipient']      ?? 'teste@exemplo.com',
        message:        $overrides['message']        ?? 'Mensagem de teste',
        idempotencyKey: $overrides['idempotencyKey'] ?? uniqid('key_', true),
        source:         $overrides['source']         ?? null,
        sourceId:       $overrides['sourceId']       ?? null,
        metadata:       $overrides['metadata']       ?? [],
    ));
}

describe('PostgresNotificationRepository', function () {

    describe('save()', function () {

        it('persiste a notificação no banco', function () {
            $repository   = new PostgresNotificationRepository();
            $notification = makeRepoNotification();

            $repository->save($notification);

            $this->assertDatabaseHas('notifications', [
                'id'     => $notification->getId(),
                'status' => 'pending',
            ]);
        });

        it('salva com status pending independente do estado local', function () {
            $repository   = new PostgresNotificationRepository();
            $notification = makeRepoNotification();

            $repository->save($notification);

            $row = DB::table('notifications')->where('id', $notification->getId())->first();

            expect($row->status)->toBe('pending')
                ->and($row->attempts)->toBe(0);
        });

        it('salva os dados do tenant, canal e destinatário corretamente', function () {
            $repository   = new PostgresNotificationRepository();
            $notification = makeRepoNotification([
                'tenantId'  => 'salon_001',
                'channel'   => Channel::Sms,
                'recipient' => '+5511999999999',
                'message'   => 'Sua consulta foi confirmada',
            ]);

            $repository->save($notification);

            $this->assertDatabaseHas('notifications', [
                'tenant_id' => 'salon_001',
                'channel'   => 'sms',
                'recipient' => '+5511999999999',
                'message'   => 'Sua consulta foi confirmada',
            ]);
        });

        it('lança exceção ao salvar com idempotency_key duplicada', function () {
            $repository = new PostgresNotificationRepository();
            $key        = 'chave-unica-duplicada';

            $repository->save(makeRepoNotification(['idempotencyKey' => $key]));

            // Segunda inserção com mesma chave viola o UNIQUE constraint
            expect(fn () => $repository->save(makeRepoNotification(['idempotencyKey' => $key])))
                ->toThrow(\Exception::class);
        });
    });

    describe('findById()', function () {

        it('retorna a notificação quando o id existe', function () {
            $repository   = new PostgresNotificationRepository();
            $notification = makeRepoNotification();

            $repository->save($notification);

            $found = $repository->findById($notification->getId());

            expect($found)->not->toBeNull()
                ->and($found->getId())->toBe($notification->getId())
                ->and($found->getChannel())->toBe(Channel::Email);
        });

        it('retorna null quando o id não existe', function () {
            $repository = new PostgresNotificationRepository();

            expect($repository->findById('uuid-que-nao-existe'))->toBeNull();
        });

        it('reconstrói a entidade com todos os campos', function () {
            $repository   = new PostgresNotificationRepository();
            $notification = makeRepoNotification([
                'tenantId'  => 'clinic_001',
                'channel'   => Channel::Slack,
                'recipient' => '#geral',
                'message'   => 'Nova mensagem!',
            ]);

            $repository->save($notification);

            $found = $repository->findById($notification->getId());

            expect($found->getTenantId())->toBe('clinic_001')
                ->and($found->getChannel())->toBe(Channel::Slack)
                ->and($found->getRecipient())->toBe('#geral')
                ->and($found->getMessage())->toBe('Nova mensagem!');
        });
    });

    describe('findByIdempotencyKey()', function () {

        it('retorna a notificação quando a chave existe', function () {
            $repository = new PostgresNotificationRepository();
            $key        = 'chave-idempotencia-unica-123';

            $repository->save(makeRepoNotification(['idempotencyKey' => $key]));

            $found = $repository->findByIdempotencyKey($key);

            expect($found)->not->toBeNull()
                ->and($found->getIdempotencyKey())->toBe($key);
        });

        it('retorna null quando a chave não existe', function () {
            $repository = new PostgresNotificationRepository();

            expect($repository->findByIdempotencyKey('chave-inexistente'))->toBeNull();
        });
    });

    describe('updateStatus()', function () {

        it('atualiza status para sent e registra sentAt', function () {
            $repository   = new PostgresNotificationRepository();
            $notification = makeRepoNotification();

            $repository->save($notification);
            $notification->markAsSent();
            $repository->updateStatus($notification);

            $found = $repository->findById($notification->getId());

            expect($found->getStatus()->isSent())->toBeTrue()
                ->and($found->getAttempts())->toBe(1)
                ->and($found->timestamps()['sentAt'])->not->toBeNull();
        });

        it('atualiza status para failed e salva a mensagem de erro', function () {
            $repository   = new PostgresNotificationRepository();
            $notification = makeRepoNotification();

            $repository->save($notification);
            $notification->markAsFailed('Timeout na conexão com SMTP');
            $repository->updateStatus($notification);

            $found = $repository->findById($notification->getId());

            expect($found->getStatus()->isFailed())->toBeTrue()
                ->and($found->errorMessage())->toBe('Timeout na conexão com SMTP')
                ->and($found->timestamps()['failedAt'])->not->toBeNull();
        });

        it('incrementa o contador de attempts a cada tentativa', function () {
            $repository   = new PostgresNotificationRepository();
            $notification = makeRepoNotification();

            $repository->save($notification);

            $notification->markAsFailed('Erro 1');
            $repository->updateStatus($notification);

            expect($repository->findById($notification->getId())->getAttempts())->toBe(1);
        });
    });

    describe('updateDeliveryStatus()', function () {

        it('grava delivered_at e external_id quando status é "delivered"', function () {
            $repository   = new PostgresNotificationRepository();
            $notification = makeRepoNotification();

            $repository->save($notification);

            $occurredAt = new DateTimeImmutable('2026-04-18 15:00:00');
            $repository->updateDeliveryStatus(
                notificationId: $notification->getId(),
                status:         'delivered',
                externalId:     'whatsapp_msg_abc123',
                occurredAt:     $occurredAt,
            );

            $row = DB::table('notifications')->where('id', $notification->getId())->first();

            expect($row->status)->toBe('delivered')
                ->and($row->external_id)->toBe('whatsapp_msg_abc123')
                ->and($row->delivered_at)->not->toBeNull()
                ->and($row->read_at)->toBeNull();
        });

        it('grava read_at quando status é "read"', function () {
            $repository   = new PostgresNotificationRepository();
            $notification = makeRepoNotification();

            $repository->save($notification);

            $repository->updateDeliveryStatus(
                notificationId: $notification->getId(),
                status:         'read',
                externalId:     'whatsapp_msg_xyz456',
                occurredAt:     new DateTimeImmutable(),
            );

            $row = DB::table('notifications')->where('id', $notification->getId())->first();

            expect($row->status)->toBe('read')
                ->and($row->read_at)->not->toBeNull();
        });
    });
});
