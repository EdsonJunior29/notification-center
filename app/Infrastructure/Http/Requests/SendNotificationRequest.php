<?php

namespace App\Infrastructure\Http\Requests;

use App\Domain\Notification\Channel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * FormRequest: encapsula as regras de validação do endpoint de notificações
 *
 * SOLID → S: única responsabilidade — validar os dados da requisição
 * Tira a validação do Controller — que fica responsável só por orquestrar
 */
class SendNotificationRequest extends FormRequest
{
    /**
     * Todos os tenants autenticados podem enviar notificações
     * A autenticação será tratada pelo Kong Gateway futuramente
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Regras de validação dos campos
     */
    public function rules(): array
    {
        return [
            'tenant_id'       => 'required|string|max:50',
            'channel'         => ['required', Rule::in(['email', 'slack', 'sms', 'msteams'])],
            'recipient'       => 'required|string',
            'message'         => 'required|string',
            'subject'         => 'nullable|string',
            'idempotency_key' => 'nullable|string|max:64',
            'source'          => 'nullable|string|max:50',
            'source_id'       => 'nullable|string|max:50',
            'metadata'        => 'nullable|array',
        ];
    }

    /**
     * Mensagens de erro customizadas
     */
    public function messages()
    {
        return [
            'tenant_id.required' => 'O tenant_id é obrigatório.',
            'channel.required'   => 'O canal é obrigatório.',
            'channel.in'         => Channel::validationMessage(),
            'recipient.required' => 'O destinatário é obrigatório.',
            'message.required'   => 'A mensagem é obrigatória.',
        ];
    }
}
