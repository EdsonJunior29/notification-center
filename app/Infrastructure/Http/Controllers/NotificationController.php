<?php

namespace App\Infrastructure\Http\Controllers;

use App\Application\DTOs\SendNotificationDTO;
use App\Application\UseCases\SendNotificationUseCase;
use App\Infrastructure\Http\Requests\SendNotificationRequest;
use App\Infrastructure\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

/**
 * Controller HTTP para envio de notificações
 *
 * SOLID → S: única responsabilidade — receber o request HTTP,
 *  validar os dados e delegar para o Use Case
 *  Não contém lógica de negócio — isso é responsabilidade do Use Case
 *
 * Retorna 202 Accepted (não 200 OK) porque o processamento
 * é assíncrono — a notificação foi aceita mas ainda não enviada
 */
class NotificationController extends Controller
{
    public function __construct(
        private readonly SendNotificationUseCase $useCase
    ) { }

    /**
     * POST /api/v1/notifications
     * Recebe e enfileira uma notificação para envio
     */
    public function send(SendNotificationRequest $request): JsonResponse
    {
        $dto = SendNotificationDTO::fromArray($request->validated());
        $notification = $this->useCase->execute($dto);

        // 202 Accepted — processamento assíncrono via Kafka
        return ApiResponse::accepted([
            'id' => $notification->getId(),
            'status' => $notification->getStatus()->value(),
        ], 'Notificação aceita para processamento');
    }
}
