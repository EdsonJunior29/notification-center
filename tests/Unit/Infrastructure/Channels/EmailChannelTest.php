<?php

use App\Domain\Notification\Channel;
use App\Domain\Notification\Notification;
use App\Domain\Notification\NotificationCreateData;
use App\Infrastructure\Channels\EmailChannel;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

// Helper para criar uma notificação de email válida
function makeEmailNotification(array $overrides = []): Notification
{
    return Notification::create(new NotificationCreateData(
        tenantId: $overrides['tenantId']       ?? 'tenant_001',
        channel: Channel::Email,
        recipient:      $overrides['recipient']      ?? 'teste@exemplo.com',
        message:        $overrides['message']        ?? 'Mensagem de teste',
        idempotencyKey: $overrides['idempotencyKey'] ?? 'key_email_001',
        metadata:       $overrides['metadata']       ?? [],
    ));
}

describe('EmailChannel', function () {

    describe('send()', function () {

        it('retrona true quando email é enviado com sucesso', function () {
            //Faz o Mail não enviar de verdade - só simunla
            Mail::fake();

            $channel = new EmailChannel();
            $notification = makeEmailNotification();

            $result = $channel->send($notification);

            expect($result)->toBeTrue();
        });

        it('envia para o destinatário correto', function () {
            Mail::fake();

            $channel = new EmailChannel();
            $notification = makeEmailNotification(['recipient' => 'cliente@exemplo.com']);

            $channel->send($notification);

            //Verifica que um email foi enviado
            Mail::assertSent(Mailable::class);
        });

        it('retirn false quando o envio falha', function () {
            //Força uma exceção ao tentar enviar
            Mail::shouldReceive('raw')->andThrow(new \Exception('Falha no servidor SMTP'));

            Log::shouldReceive('error')->once();

            $channel = new EmailChannel();
            $notification = makeEmailNotification();

            $result = $channel->send($notification);

            expect($result)->toBeFalse();
        });
    });

    describe('isAvailable()', function () {

        it('retorna false quando host do smtp não está configurado', function () {
            config(['mail.mailers.smtp.host' => '']);

            $channel = new EmailChannel();

            expect($channel->isAvailable())->toBeFalse();
        });

        it('retorna true quando host do smtp está configurado', function () {
            config(['mail.mailers.smtp.host' => 'smtp.exemplo.com']);

            $channel = new EmailChannel();

            expect($channel->isAvailable())->toBeTrue();
        });
    });
});
