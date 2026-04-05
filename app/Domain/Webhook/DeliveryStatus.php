<?php

namespace App\Domain\Webhook;

/**
 * Enum que normaliza os status de TODOS os canais de comunicações para uma linguagem única, facilitando a integração e o entendimento dos status de entrega das mensagens.
 * Cada canal tem seus próprios termos - Aqui eles viram um padrão só, para facilitar a vida de quem for consumir os dados.
 * SOLID -> Single Responsibility Principle: Cada status tem uma única responsabilidade, que é representar o estado da entrega da mensagem.
 */

enum DeliveryStatus: string
{
    case Sent = 'sent'; //enviado ao canal (não ao usuário ainda)
    case Delivered = 'delivered'; // Chegou ao dispositivo do usuário
    case Read = 'read'; // usuário abriu a mensagem / leu a mensagem
    case Failed = 'failed'; // Falha na entrega, pode ser por diversos motivos: número inválido, bloqueio do usuário, falha na rede, etc.
    case Unknown = 'unknown'; // Status não mapeado ou não reconhecido, para garantir que o sistema continue funcionando mesmo com status inesperados.


    /**
     * WhatsApp usa :
     *      sent -> mensagem foi enviada ao WhatsApp, mas ainda não chegou ao dispositivo do usuário.
     *      delivered -> mensagem chegou ao dispositivo do usuário, mas ainda não foi lida.
     *      read -> usuário abriu a mensagem e leu o conteúdo.
     *      failed -> falha na entrega, pode ser por diversos motivos: número inválido, bloqueio do usuário, falha na rede, etc.
     * Telegram usa:
     *      Confirmação via message_id: se a mensagem foi enviada com sucesso,
     *      o Telegram retorna um message_id. Se não for possível entregar a mensagem, o status pode ser considerado como 'failed'
     *  Sms usa:
     *      sent -> mensagem foi enviada para a operadora, mas ainda não foi entregue ao usuário.
     *      delivered -> mensagem foi entregue ao dispositivo do usuário.
     *      undelivered -> falha na entrega, pode ser por diversos motivos: número inválido, bloqueio do usuário, falha na rede, etc.
     *      faled -> falha na entrega, pode ser por diversos motivos: número inválido, bloqueio do usuário, falha na rede, etc.
     * Slack usa:
     *   ok (sem granularidade de status) -> mensagem foi enviada com sucesso, mas não há confirmação de entrega ou leitura.
     * MS Teams usa:
     *  accepted -> mensagem foi aceita pelo MS Teams, mas não há confirmação de entrega ou leitura.
     *  replyToActivity -> se a mensagem for uma resposta a uma atividade anterior, o status pode ser considerado como 'delivered' ou 'read' dependendo do contexto.
     * Email usa:
     *    sent -> email foi enviado para o servidor de email, mas ainda não foi entregue ao destinatário.
     *    delivered -> email foi entregue à caixa de entrada do destinatário.
     *    opened -> destinatário abriu o email, mas isso depende do rastreamento de abertura, que pode não ser 100% confiável.
     *    failed -> falha na entrega, pode ser por diversos motivos: endereço de email inválido, caixa de entrada cheia, bloqueio do destinatário, etc.
     *    clicked -> destinatário clicou em um link dentro do email, mas isso depende do rastreamento de cliques, que também pode não ser 100% confiável.
     *    bounced -> email foi rejeitado pelo servidor de email do destinatário, indicando que a entrega falhou, geralmente devido a um endereço de email
     *          inválido ou problemas temporários no servidor do destinatário.
     *    spam_reported -> destinatário marcou o email como spam, indicando que a entrega falhou e que o remetente pode ser bloqueado no futuro.
    */

    public function label(): string
    {
        return match ($this) {
            self::Sent => 'Enviado',
            self::Delivered => 'Entregue ao dispositivo',
            self::Read => 'Lido pelo usuário',
            self::Failed => 'Falha na entrega',
            self::Unknown => 'Desconecido',
        };
    }

    public static function fromString(string $value): self
    {
        // TryFrom tenta criar uma instância do enum a partir do valor da string,
        // se não conseguir, retorna null, e aí usamos o operador de coalescência nula para retornar o status Unknown.

        // Isso é seguro pois webhooks externos podem enviar status desconhecidos.
        return self::tryFrom($value) ?? self::Unknown;
    }
}
