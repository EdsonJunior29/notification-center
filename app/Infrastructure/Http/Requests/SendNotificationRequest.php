<?php

namespace App\Infrastructure\Http\Requests;

use App\Domain\Notification\Channel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SendNotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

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
