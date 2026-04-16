<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Canais de Notificação
    |--------------------------------------------------------------------------
    | Configurações de credenciais para cada canal de envio
    | Todos os valores sensíveis devem estar no .env
    */
    'channels' => [

        /*
        | Email — usa o sistema de mail do Laravel
        | Configurado via MAIL_* no .env
        */
        'email' => [
            'webhook_public_key' => env('EMAIL_WEBHOOK_PUBLIC_KEY'),
        ],

        /*
        | Slack — usa Incoming Webhook
        | Crie em: https://api.slack.com/apps
        */
        'slack' => [
            'webhook_url'    => env('SLACK_WEBHOOK_URL'),
            'signing_secret' => env('SLACK_SIGNING_SECRET'),
        ],

        /*
        | SMS — HTTP genérico (sem Twilio/Vonage)
        | Configure com o provedor de sua escolha
        */
        'sms' => [
            'api_url'         => env('SMS_API_URL'),
            'api_key'         => env('SMS_API_KEY'),
            'from'            => env('SMS_FROM'),
            'webhook_api_key' => env('SMS_WEBHOOK_API_KEY'),
        ],

        /*
        | MS Teams — usa Incoming Webhook
        | Crie em: https://teams.microsoft.com
        */
        'msteams' => [
            'webhook_url' => env('MSTEAMS_WEBHOOK_URL'),
        ],

        /*
        | WhatsApp — Meta Business API
        | Crie em: https://developers.facebook.com
        */
        'whatsapp' => [
            'webhook_secret' => env('WHATSAPP_WEBHOOK_SECRET'),
            'verify_token'   => env('WHATSAPP_VERIFY_TOKEN'),
        ],

        /*
        | Telegram — Bot API
        | Crie em: https://t.me/BotFather
        */
        'telegram' => [
            'bot_token'      => env('TELEGRAM_BOT_TOKEN'),
            'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'),
        ],
    ],
];
