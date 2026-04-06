<?php

namespace App\Domain\Ports;

use App\Domain\Notification\Notification;

/**
 * Port de saída -> Interface que define os métodos para enviar notificações e verificar a disponibilidade do canal de notificação.
 * Essa interface é implementada por adaptadores que se comunicam com serviços de notificação externos, como email, SMS, etc.
 *
 * SOLID -> S - Single Responsibility Principle: A interface NotificationChannelPort tem uma única responsabilidade,
 *  que é definir os métodos para enviar notificações e verificar a disponibilidade do canal de notificação.
 *
 * SOLID -> O - Open/Closed Principle: A interface NotificationChannelPort está aberta para
 *  extensão (podemos criar novos adaptadores para diferentes canais de notificação),
 *  mas fechada para modificação (não precisamos alterar a interface para adicionar novos canais).
 * SOLID -> L - Liskov Substitution Principle: Os adaptadores que implementam a interface NotificationChannelPort
 *  podem ser substituídos por outros adaptadores sem afetar o funcionamento do sistema, desde que implementem os métodos definidos na interface.
 *
 * SOLID -> D - Dependency Inversion Principle: A interface NotificationChannelPort depende de abstrações (Notification),
 * e os adaptadores que implementam essa interface dependem dela, não de detalhes concretos.
 *
 * SOLID -> I - Interface Segregation Principle: A interface NotificationChannelPort é específica para o envio de notificações e verificação de disponibilidade,
 *  e não inclui métodos que não são relevantes para essa funcionalidade, seguindo o princípio de segregação de interfaces.
 *
 * Design de Arquitetura Hexagonal: A interface NotificationChannelPort é um exemplo de port de saída em
 *  uma arquitetura hexagonal, onde os adaptadores que implementam essa interface são responsáveis por se
 *  comunicar com serviços de notificação externos, enquanto o núcleo da aplicação permanece independente desses detalhes de implementação.
 *
 * Essa interface é parte do design de uma arquitetura hexagonal, onde os adaptadores que implementam essa interface
 * são responsáveis por se comunicar com serviços de notificação externos, enquanto o núcleo da aplicação permanece independente desses detalhes de implementação.
*/

interface NotificationChannelPort
{
    /**
     * Método Send
     * Recebe a entidade completa - tem acesso a tudo que precisa para enviar a notificação, e é responsável por extrair as informações necessárias para o envio.
     * Retorna true se enviou com sucesso, false caso contrário.
     */
    public function send(Notification $notification): bool;

    /**
     * Método isAvailable
     * Verifica se o canal está configurado corretamente antes de tentar enviar uma notificação, para evitar falhas desnecessárias.
     * Evita tentar enviar sem credenciais configuradas, o que pode resultar em erros ou falhas de envio.
     */
    public function isAvailable(): bool;
}
