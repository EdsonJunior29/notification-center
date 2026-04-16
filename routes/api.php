<?php

use App\Infrastructure\Http\Controllers\NotificationController;
use App\Infrastructure\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - Notification Center
|--------------------------------------------------------------------------
| Todas as rotas são prefixadas com /api automaticamente pelo Laravel
|
| Rotas disponíveis:
| POST /api/v1/notifications              → envia notificação
| POST /api/v1/webhooks/{channel}         → recebe webhook de status
| GET  /api/v1/webhooks/{channel}/verify  → verificação inicial da URL
*/

Route::prefix('v1')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Notificações
    |--------------------------------------------------------------------------
    | POST /api/v1/notifications
    | Recebe e enfileira uma notificação para envio assíncrono via Kafka
    | Retorna 202 Accepted com o id e status da notificação
    */
    Route::post('/notifications', [NotificationController::class, 'send']);

    /*
    |--------------------------------------------------------------------------
    | Webhooks
    |--------------------------------------------------------------------------
    | POST /api/v1/webhooks/{channel}
    | Recebe webhook de status de entrega do canal externo
    | Ex: WhatsApp confirma que mensagem foi lida
    |
    | GET /api/v1/webhooks/{channel}/verify
    | Verificação inicial da URL — WhatsApp faz GET antes de enviar webhooks
    */
    Route::prefix('webhooks')->group(function () {
        Route::post('/{channel}',       [WebhookController::class, 'handle']);
        Route::get('/{channel}/verify', [WebhookController::class, 'verify']);
    });

});
