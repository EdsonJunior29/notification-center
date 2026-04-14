<?php

namespace App\Domain\Notification;

/**
 * Enum garante que só canais válidos existam no sitema, evitando erros de digitação e facilitando a manutenção do código.
 *
 *  SOLID -> S : responsabilidade única de representar os canais de notificação e fornecer um método para obter um rótulo legível.
 *
 *  SOLID -> O : o enum é aberto para extensão (podemos adicionar novos canais facilmente)
 *               mas fechado para modificação (não precisamos alterar o código existente para adicionar um novo canal).
 *
 *  SOLID -> L : o enum é um tipo específico que pode ser usado em vez de tipos genéricos, garantindo que apenas valores válidos sejam usados.
 *
 *  SOLID -> I : o enum não depende de interfaces, mas pode ser usado em conjunto com interfaces
 *              para garantir que as classes que usam canais de notificação implementem os métodos necessários.
 *
 *  SOLID -> D : o enum é uma abstração que pode ser usada para criar instâncias de canais de notificação
 *              sem depender de implementações concretas, facilitando a injeção de dependências e a testabilidade do código.
 */

enum Channel: string
{
    case Email = 'email';
    case Slack = 'slack';
    case Sms = 'sms';
    case MsTeams = 'msteams';


    /**
     * match é uma estrutura de controle do PHP 8+
     * que compara um valor e retorna um resultado com base em casos correspondentes.
     * É parecido com o switch mas mais seguro e mais conciso.
     * Neste caso, estamos usando o match para retornar um rótulo legível para cada canal de notificação.
     *
     * Eu envio o valor do enum ($this) para o match, e ele compara com cada caso (self::Email, self::Slack, self::MsTeams etc.)
     * e retorna a string correspondente ('Email', 'Slack', 'Ms Teams' etc.) para cada caso.
     */
    public function label(): string
    {
       return match ($this) {
            //$this é o valor atual do enum, ou seja, o canal de notificação que estamos representando.
            // ex: se for Channel::Slack, retorna 'Slack'
           self::Email => 'Email',
           self::Slack => 'Slack',
           self::Sms => 'Sms',
           self::MsTeams => 'Ms Teams',
       };
    }

    /**
     * Gera dinamicamente a mensagem de validação com os canais disponíveis.
     *
     * Usa array_column para estrair os valores do Enum(email, slack, sms, msteams)
     * e implode para transformar o array em uma string separada por círgula.
     *
     * Vantagem: se um novo canal for adicionado no Enum(ex: Whatsapp), a
     * mensagem de validação é atualizada automaticamente - sem precisar
     * alterar nunhum outro arquivo.
     *
     * Exemplo de retorno:
     *  "Canal inválido. Use: email, slack, sms, msteams."
     */
    public static function validationMessage(): string
    {
        $channels = implode(', ', array_column(self::cases(), 'value'));
        return "Canal inválido. Use: {$channels}.";
    }
}
