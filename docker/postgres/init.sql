-- ============================================================
-- init.sql - PostgreSQL
-- Script de inicialização do banco de dados
--
-- Executado automaticamente pelo PostgreSQL na PRIMEIRA vez
-- que o container sobe (docker-entrypoint-initdb.d/)
--
-- Nas próximas vezes que o container subir, este script
-- NÃO é executado novamente — os dados já existem no volume.
--
-- Responsabilidade: criar a estrutura inicial do banco
-- As migrations do Laravel vão gerenciar alterações futuras
-- ============================================================

-- ============================================================
-- TABELA: notifications
-- Armazena todas as notificações enviadas pelo sistema
-- e seus respectivos status ao longo do ciclo de vida
-- ============================================================
CREATE TABLE IF NOT EXISTS notifications (

    -- Identificador único da notificação (UUID v4)
    -- Gerado automaticamente pelo PostgreSQL
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),

    -- tenant_id: identifica qual cliente/sistema originou a notificação
    -- Fundamental para o multi-tenancy — cada tenant só vê seus dados
    -- Ex: "salon_001", "clinic_002", "ecommerce_003"
    tenant_id VARCHAR(50) NOT NULL,

    -- source: sistema que originou a notificação
    -- Ex: "salon", "ecommerce", "clinic"
    -- Permite filtrar no dashboard por sistema de origem
    source VARCHAR(50),

    -- source_id: ID do registro no sistema de origem
    -- Ex: ID do agendamento no salão, ID do pedido no e-commerce
    source_id VARCHAR(50),

    -- Canal de envio da notificação
    -- Valores possíveis: email, slack, sms, msteams, whatsapp, telegram
    channel VARCHAR(20) NOT NULL,

    -- Destinatário da notificação
    -- Varia por canal: email (endereço), sms (telefone), slack (#canal)
    recipient TEXT NOT NULL,

    -- Conteúdo da mensagem a ser enviada
    message TEXT NOT NULL,

    -- Assunto — usado principalmente pelo canal de email
    subject TEXT,

    -- Status atual da notificação no ciclo de vida
    -- pending  → criada, aguardando processamento pelo consumer
    -- sent     → enviada com sucesso para o canal
    -- failed   → falhou após todas as tentativas (vai para DLQ)
    status VARCHAR(10) NOT NULL DEFAULT 'pending',

    -- Chave de idempotência — evita envios duplicados
    -- Se o cliente enviar a mesma requisição duas vezes (ex: retry),
    -- o sistema identifica pelo idempotency_key e não processa novamente
    idempotency_key VARCHAR(64) NOT NULL UNIQUE,

    -- ID da mensagem no sistema externo do canal
    -- Ex: message_id do WhatsApp, sg_message_id do SendGrid
    -- Usado para correlacionar webhooks de status com a notificação
    external_id VARCHAR(150),

    -- Número de tentativas de envio realizadas
    -- O consumer incrementa a cada tentativa (máximo 3 antes de ir para DLQ)
    attempts INT NOT NULL DEFAULT 0,

    -- Mensagem de erro da última tentativa falha
    -- Útil para diagnóstico no dashboard e reprocessamento manual
    error_message TEXT,

    -- Campo flexível para dados adicionais em formato JSON
    -- Ex: {"subject": "...", "promotion_id": "...", "order_id": "..."}
    -- Permite armazenar contexto sem alterar a estrutura da tabela
    metadata JSONB,

    -- Quando a notificação foi criada (status: pending)
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    -- Quando foi enviada com sucesso para o canal (status: sent)
    sent_at TIMESTAMPTZ,

    -- Quando falhou definitivamente (status: failed)
    failed_at TIMESTAMPTZ,

    -- Quando chegou ao dispositivo do destinatário (via webhook)
    -- Ex: WhatsApp confirma entrega ao celular
    delivered_at TIMESTAMPTZ,

    -- Quando o destinatário leu a mensagem (via webhook)
    -- Ex: WhatsApp confirma leitura, Email confirma abertura
    read_at TIMESTAMPTZ
);

-- ============================================================
-- ÍNDICES — otimizam as queries mais frequentes do sistema
-- Sem índices, o PostgreSQL faz full table scan (lento)
-- Com índices, usa B-tree para busca O(log n) (rápido)
-- ============================================================

-- Filtra notificações por tenant (multi-tenancy)
-- Query frequente: "todas as notificações do tenant X"
CREATE INDEX IF NOT EXISTS idx_notifications_tenant
    ON notifications(tenant_id);

-- Filtra por status — usado pelo worker e pelo dashboard
-- Query frequente: "todas as notificações pendentes"
CREATE INDEX IF NOT EXISTS idx_notifications_status
    ON notifications(status);

-- Filtra por canal — usado pelo dashboard
-- Query frequente: "todas as notificações por email"
CREATE INDEX IF NOT EXISTS idx_notifications_channel
    ON notifications(channel);

-- Filtra por sistema de origem
-- Query frequente: "todas as notificações do salão"
CREATE INDEX IF NOT EXISTS idx_notifications_source
    ON notifications(source);

-- Ordena por data de criação — usado nas listagens do dashboard
-- DESC = mais recentes primeiro
CREATE INDEX IF NOT EXISTS idx_notifications_created_at
    ON notifications(created_at DESC);

-- Busca por external_id — usado ao receber webhooks
-- Query frequente: "encontra a notificação com este ID externo"
CREATE INDEX IF NOT EXISTS idx_notifications_external_id
    ON notifications(external_id);

-- Índice composto: tenant + status juntos
-- Query frequente: "notificações pendentes do tenant X"
-- Mais eficiente que dois índices separados para esta query específica
CREATE INDEX IF NOT EXISTS idx_notifications_tenant_status
    ON notifications(tenant_id, status);

-- Índice composto: canal + status juntos
-- Query frequente no dashboard: "emails que falharam hoje"
CREATE INDEX IF NOT EXISTS idx_notifications_channel_status
    ON notifications(channel, status);