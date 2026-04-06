<?php

namespace App\Domain\Ports;

use App\Domain\Webhook\DeliveryStatusEvent;

/**
 * Port de entrada para webhooks de status de entrega.
 * Define os contratos necessários para processar, validar e verificar os webhooks recebidos.
 *
 * SOLID -> S - single responsibility principle - A interface tem uma única responsabilidade: definir os métodos relacionados
 *  ao processamento de webhooks de status de entrega.
 *
 * SOLID -> O - open/closed principle - A interface é aberta para extensão (podemos adicionar novos métodos sem modificar os existentes)
 *  e fechada para modificação (não precisamos alterar os métodos existentes para adicionar novas funcionalidades).
 *
 * SOLID -> L - Liskov substitution principle - Qualquer implementação dessa interface pode ser usada no lugar de outra sem afetar a funcionalidade do sistema.
 *
 * SOLID -> I - interface segregation principle - A interface é específica para o contexto de webhooks de status de entrega,
 * evitando a necessidade de implementar métodos irrelevantes para outras funcionalidades.
 *
 * SOLID -> D - dependency inversion principle - O código de alto nível (controladores, serviços) depende de abstrações (interfaces)
 * em vez de implementações concretas, facilitando a manutenção e a testabilidade do sistema.
 *
 * Design da Arquitetura Hexagonal: esta interface é um port de entrada - O mundo externo(canais como Whatsapp, Slack, etc)
 *  se comunica com o sistema através dos adapters que implementam essa interface,
 *  permitindo que o núcleo do sistema (domínio) permaneça isolado e independente de detalhes de implementação específicos de cada canal.
 */

interface WebhookProcessorPort
{
    /**
     * Método process
     * Pocessa o payload bruto recebido do canal externo e normaliza para um DeliveryStatusEvent - liguagem única do domínio,
     * facilitando o processamento interno e a integração com outros componentes do sistema.
     *
     * Cada canal envia um formato diferente, o processar traduz para o padrão.
     */
    public function process(array $payload): DeliveryStatusEvent;

    /**
     * Método validate
     * Valida se o webhook é ligítimo antes de processar, verificando assinaturas, tokens ou outros mecanismos de segurança específicos do canal.
     * Cada canl tem sua própria forma de autenticar:
     *  - Whatsapp - HMAC-SHA256 no header x-hub-signature-256
     *  - Slack - HMAC-SHA256 no header X-Slack-Signature
     *  - Telegram - token secreto no header x-telegram-bot-api-secret-token
     *  - SMS - API key no header x-api-key
     */
    public function validate(array $payload, array $headers): bool;

    /**
     * Método supportsVerification
     * Indica se o canal precisa de verificação inicial da URL.
     * Alguns canais, como o Facebook Messenger, exigem uma etapa de verificação para confirmar a propriedade da URL do webhook.
     *  - Whatsapp - GET com hub.challenge, hub.verify_token e hub.mode
     *  - Slack - POST com challenge que precisa ser retornado
     *  - Telegram - Não tem verificação de URL - registro via setWebhook na API do Telegram
     */
    public function supportsVerification(string $channel): bool;

    /**
     * Método verify
     * Realiza a veificação inicial da URL quando solicitado pelo canal.
     * Retorna a string de verificação (challenge) se válido, ou false se o token for inválido
     */
    public function verify(array $queryParams): string|false;
}
