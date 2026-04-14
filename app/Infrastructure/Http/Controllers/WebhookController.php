<?php

namespace App\Infrastructure\Http\Controllers;

use App\Application\UseCases\ProcessDeliveryStatusUseCase;
use App\Domain\Ports\WebhookProcessorPort;
use App\Infrastructure\Http\Responses\ApiResponse;
use App\Infrastructure\Webhooks\WebhookProcessorFactory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Controller HTTP para recebimento de webhooks dos canais externos
 *
 * SOLID → S: única responsabilidade — receber webhooks HTTP,
 *  validar autenticidade e delegar para o processor correto
 *
 * Um único endpoint para todos os canais:
 * POST /api/v1/webhooks/{channel}
 * GET  /api/v1/webhooks/{channel}/verify
 *
 * O {channel} na URL decide qual processor usar
 */
class WebhookController extends Controller
{
    public function __construct(
        private readonly WebhookProcessorFactory      $factory,
        private readonly ProcessDeliveryStatusUseCase $useCase,
    ) {}

    /**
     * POST /api/v1/webhooks/{channel}
     * Recebe webhook de status de entrega do canal externo
     */
   public function handle(Request $request, string $channel): JsonResponse
    {
        try {
            $processor = $this->factory->make($channel);
        } catch (\InvalidArgumentException) {
            return ApiResponse::notFound("Canal [{$channel}] não suportado.");
        }

        return $this->process($processor, $request);
    }

    /**
     * GET /api/v1/webhooks/{channel}/verify
     * Verificação inicial da URL — WhatsApp e outros canais
     * fazem um GET para confirmar que a URL é válida
     */
    public function verify(Request $request, string $channel): mixed
    {
        try {
            $processor = $this->factory->make($channel);
        } catch (\InvalidArgumentException) {
            return ApiResponse::notFound("Canal [{$channel}] não suportado.");
        }

        return $this->processVerification($processor, $request);
    }

    private function process(
        WebhookProcessorPort $processor,
        Request $request
    ): JsonResponse {
        if (!$processor->validate($request->all(), $request->headers->all())) {
            return ApiResponse::unauthorized('Webhook inválido.');
        }

        $challengeResponse = $this->resolveChallenge($processor, $request->all());

        if ($challengeResponse !== null) {
            return $challengeResponse;
        }

        $event = $processor->process($request->all());
        $this->useCase->execute($event);

        return ApiResponse::success(null, 'Webhook recebido.');
    }

    /**
     * Processa a verificação da URL do canal
     */
    private function processVerification(
        \App\Domain\Ports\WebhookProcessorPort $processor,
        Request $request
    ): mixed {
        if (!$processor->supportsVerification()) {
            return ApiResponse::error("Este canal não suporta verificação.");
        }

        $result = $processor->verify($request->query());

        if ($result === false) {
            return ApiResponse::unauthorized('Token de verificação inválido.');
        }

        // WhatsApp espera o challenge como plain text
        return response($result, 200)->header('Content-Type', 'text/plain');
    }
}
