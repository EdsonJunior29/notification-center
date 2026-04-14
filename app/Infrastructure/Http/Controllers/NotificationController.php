<?php

use App\Application\DTOs\SendNotificationDTO;
use App\Application\UseCases\SendNotificationUseCase;
use App\Infrastructure\Http\Requests\SendNotificationRequest;
use App\Infrastructure\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class NotificationController extends Controller
{
    public function __construct(
        private readonly SendNotificationUseCase $useCase
    ) { }

    public function send(SendNotificationRequest $request): JsonResponse
    {
        $dto = SendNotificationDTO::fromArray($request->validated());
        $notification = $this->useCase->execute($dto);

        return ApiResponse::accepted([
            'id' => $notification->getId(),
            'status' => $notification->getStatus()->value(),
        ], 'Notificação aceita para processamento');
    }
}
