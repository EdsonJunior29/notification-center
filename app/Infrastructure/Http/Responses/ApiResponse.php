<?php

namespace App\Infrastructure\Http\Responses;

use Illuminate\Http\JsonResponse;

/**
 * Padroniza todos os retornos da API em um formato único
 *
 * SOLID → S: única responsabilidade — formatar respostas HTTP
 *
 * Garante que todos os endpoints retornem o mesmo formato:
 * {
 *   "success": true,
 *   "data": { ... },
 *   "message": "..."
 * }
 */
class ApiResponse
{
    /**
     * Resposta de sucesso — 200 OK
     */
    public static function success(mixed $data, string $message = 'OK'): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data'    => $data,
        ], 200);
    }

    /**
     * Resposta de recurso criado/aceito — 202 Accepted
     * Usado para operações assíncronas (ex: envio via Kafka)
     */
    public static function accepted(mixed $data, string $message = 'Aceito para processamento'): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data'    => $data,
        ], 202);
    }

    /**
     * Resposta de erro — 400 Bad Request
     */
    public static function error(string $message, int $status = 400): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data'    => null,
        ], $status);
    }

    /**
     * Resposta de não encontrado — 404 Not Found
     */
    public static function notFound(string $message = 'Recurso não encontrado'): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data'    => null,
        ], 404);
    }

    /**
     * Resposta de não autorizado — 401 Unauthorized
     */
    public static function unauthorized(string $message = 'Não autorizado'): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data'    => null,
        ], 401);
    }
}
