<?php

use App\Domain\Notification\NotificationStatus;

describe('NotificationStatus', function () {

    describe('factory methods', function () {

        it('cria status peding', function () {
            $status = NotificationStatus::pending();
            expect($status->value())->toBe('pending');
        });

        it('cria status sent', function () {
            $status = NotificationStatus::sent();
            expect($status->value())->toBe('sent');
        });

        it('cria status failed', function () {
            $status = NotificationStatus::failed();
            expect($status->value())->toBe('failed');
        });
    });

    describe('métodos is*()', function () {

        it('isPending() retorna true para status pending', function () {
            expect(NotificationStatus::pending()->isPending())->toBeTrue();
        });

        it('isPending() retorna false para status sent', function () {
            expect(NotificationStatus::sent()->isPending())->toBeFalse();
        });

        it('isSent() retorna true para status sent', function () {
            expect(NotificationStatus::sent()->isSent())->toBeTrue();
        });

        it('isSent() retorna false para status pendeng', function () {
            expect(NotificationStatus::pending()->isSent())->toBeFalse();
        });

        it('isFailed() retorna true para status failed', function () {
            expect(NotificationStatus::failed()->isFailed())->toBeTrue();
        });

        it('isFailed() retorna false para status pending', function () {
            expect(NotificationStatus::pending()->isFailed())->toBeFalse();
        });
    });

    describe('fromString()', function () {
        
        it('cria status a partir de string pending', function () {
            $status = NotificationStatus::fromString('pending');
            expect($status->isPending())->toBeTrue();
        });

        it('cria status a partir de string sent', function () {
            $status = NotificationStatus::fromString('sent');
            expect($status->isSent())->toBeTrue();
        });

        it('cria status a partir de string failed', function () {
            $status = NotificationStatus::fromString('failed');
            expect($status->isFailed())->toBeTrue();
        });

        it('lança exceção para string inválida', function () {
            expect(fn () => NotificationStatus::fromString('invalido'))
                ->toThrow(\InvalidArgumentException::class);
        });
    });

    describe('equals()', function () {

        it('retorna true para dois status iguais', function () {
            $a = NotificationStatus::pending();
            $b = NotificationStatus::pending();

            expect($a->equals($b))->toBeTrue();
        });

        it('retorna false para dois status diferentes', function () {
            $a = NotificationStatus::pending();
            $b = NotificationStatus::sent();
            expect($a->equals($b))->toBeFalse();
        });
    });

    describe('__toString()', function () {

        it('converte para string corretamente', function () {
            expect((string) NotificationStatus::pending())->toBe('pending');
            expect((string) NotificationStatus::sent())->toBe('sent');
            expect((string) NotificationStatus::failed())->toBe('failed');
        });
    });
});
