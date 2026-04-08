<?php

use App\Domain\Notification\Channel;

describe('Channel', function () {

    describe('cases', function () {

        it('possui o case Email com valor email', function () {
            expect(Channel::Email->value)->toBe('email');
        });

        it('possui o case Slack com o valor slack', function () {
            expect(Channel::Slack->value)->toBe('slack');
        });

        it('possui o case Sms com o alor sms', function() {
            expect(Channel::Sms->value)->toBe('sms');
        });

        it('possui o case MsTeams com o valor msteams', function () {
            expect(Channel::MsTeams->value)->toBe('msteams');
        });
    });

    describe('label()', function () {

        it('deve retornar label correta para Email', function () {
            expect(Channel::Email->label())->toBe('Email');
        });

        it('deve retornar label correta para Slack', function () {
            expect(Channel::Slack->label())->toBe('Slack');
        });

        it('deve retornar label correta para Sms', function () {
            expect(Channel::Sms->label())->toBe('Sms');
        });

        it('deve retornar correto para MsTeams', function () {
            expect(Channel::MsTeams->label())->toBe('Ms Teams');
        });
    });

    describe('from()', function () {

        it('deve criar Channel a partir da string válida', function () {
            expect(Channel::from('email'))->toBe(Channel::Email);
            expect(Channel::from('slack'))->toBe(Channel::Slack);
            expect(Channel::from('sms'))->toBe(Channel::Sms);
            expect(Channel::from('msteams'))->toBe(Channel::MsTeams);
        });

        it('deve lançar exceção para string inválida', function () {
            expect(fn () => Channel::from('teste'))
                ->toThrow(\ValueError::class);
        });
    });
});
