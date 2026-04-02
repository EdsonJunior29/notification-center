# 📬 Notification Center

Central de notificações multi-tenant construída com Laravel e Apache Kafka.
Permite enviar notificações por múltiplos canais (Email, Slack, SMS, MS Teams) de forma assíncrona e escalável.

---

## 📋 Pré-requisitos

- [Docker](https://www.docker.com/) instalado
- [Docker Compose](https://docs.docker.com/compose/) instalado
- [Infra](https://github.com/seu-usuario/infra) rodando

---

## 🏗️ Arquitetura

O projeto segue a **Arquitetura Hexagonal (Ports & Adapters)** com os princípios **SOLID**:

```
app/
├── Domain/                 # Regras de negócio puras (sem dependências externas)
│   ├── Notification/       # Entidade, Value Objects e Enums
│   ├── Ports/              # Interfaces (contratos)
│   └── Webhook/            # Eventos de status de entrega
│
├── Application/            # Orquestra os fluxos
│   ├── DTOs/               # Objetos de transferência de dados
│   └── UseCases/           # Casos de uso da aplicação
│
└── Infrastructure/         # Implementações concretas (adapters)
    ├── Channels/            # Email, Slack, SMS, MS Teams
    ├── Factory/             # Factory de canais de notificação
    ├── Http/Controllers/    # Controllers REST
    ├── Kafka/               # Producer e Consumer
    ├── Repository/          # Acesso ao banco de dados
    └── Webhooks/            # Processors de webhooks por canal
```

---

## 🚀 Como subir

```bash
# 1. Certifique-se que a infra está rodando
cd ../infra && docker compose up -d

# 2. Clone o repositório
git clone https://github.com/EdsonJunior29/notification-center.git
cd notification-center

# 3. Copie o arquivo de variáveis de ambiente
cp .env.example .env

# 4. Preencha as variáveis no .env
nano .env

# 5. Suba os containers
docker compose up -d

# 6. Rode as migrations
docker compose exec app php artisan migrate
```

---

## 📦 Serviços

| Serviço | Descrição | Porta |
|---|---|---|
| **app** | Laravel API (PHP-FPM) | — |
| **nginx** | Servidor web | `8000` |
| **worker** | Consumer Kafka (24/7) | — |

---

## 🔌 Canais de notificação suportados

| Canal | Envio | Webhook de status |
|---|---|---|
| **Email** | ✅ | ✅ (delivered, open) |
| **Slack** | ✅ | ✅ (delivered) |
| **SMS** | ✅ | ✅ (delivered, failed) |
| **MS Teams** | ✅ | ✅ (delivered, read) |
| **WhatsApp** | 🔜 | ✅ (sent, delivered, read) |
| **Telegram** | 🔜 | ✅ (delivered) |

---

## 📡 Endpoints da API

### Enviar notificação
```
POST /api/v1/notifications
```

**Body:**
```json
{
    "tenant_id": "salon_001",
    "channel": "email",
    "recipient": "cliente@exemplo.com",
    "message": "Sua consulta está confirmada!",
    "subject": "Confirmação de consulta",
    "idempotency_key": "chave-unica-opcional",
    "source": "salon",
    "source_id": "agendamento_123",
    "metadata": {}
}
```

**Resposta:**
```json
{
    "id": "uuid-da-notificacao",
    "status": "pending"
}
```

### Webhooks de status
```
POST /api/v1/webhooks/{channel}
GET  /api/v1/webhooks/{channel}/verify
```

Canais disponíveis: `email`, `slack`, `sms`, `msteams`, `whatsapp`, `telegram`

---

## 📨 Tópicos Kafka

| Tópico | Direção | Descrição |
|---|---|---|
| `notifications` | Producer → Consumer | Fila principal de envio |
| `notifications.status` | Consumer → Outros sistemas | Status de entrega |
| `notifications.dlq` | Consumer → DLQ | Mensagens que falharam 3x |

---

## 🗃️ Banco de dados

### Tabela `notifications`

| Campo | Tipo | Descrição |
|---|---|---|
| `id` | UUID | Identificador único |
| `tenant_id` | VARCHAR | Identificador do tenant |
| `channel` | VARCHAR | Canal de envio |
| `recipient` | TEXT | Destinatário |
| `message` | TEXT | Conteúdo da mensagem |
| `status` | VARCHAR | `pending`, `sent`, `failed` |
| `idempotency_key` | VARCHAR | Chave para evitar duplicatas |
| `external_id` | VARCHAR | ID no sistema externo do canal |
| `attempts` | INT | Número de tentativas |
| `error_message` | TEXT | Motivo da falha |
| `metadata` | JSONB | Dados extras em JSON |
| `created_at` | TIMESTAMPTZ | Data de criação |
| `sent_at` | TIMESTAMPTZ | Data de envio |
| `failed_at` | TIMESTAMPTZ | Data de falha |
| `delivered_at` | TIMESTAMPTZ | Data de entrega ao dispositivo |
| `read_at` | TIMESTAMPTZ | Data de leitura |

---

## 🧪 Testes

O projeto utiliza [Pest](https://pestphp.com/) para testes.

```bash
# Roda todos os testes
docker compose exec app ./vendor/bin/pest

# Roda só os testes de arquitetura
docker compose exec app ./vendor/bin/pest tests/Arch

# Roda só os testes unitários
docker compose exec app ./vendor/bin/pest tests/Unit

# Roda com cobertura de código
docker compose exec app ./vendor/bin/pest --coverage
```

### Tipos de testes

| Pasta | Tipo | Descrição |
|---|---|---|
| `tests/Unit` | Unitário | Testa classes isoladas sem banco ou Kafka |
| `tests/Integration` | Integração | Testa com banco de dados real |
| `tests/Feature` | Feature | Testa fluxo HTTP completo |
| `tests/Arch` | Arquitetura | Valida regras da arquitetura hexagonal |

---

## 🔧 Variáveis de ambiente

| Variável | Descrição | Exemplo |
|---|---|---|
| `DB_HOST` | Host do PostgreSQL | `postgres` |
| `DB_DATABASE` | Nome do banco | `notifications_db` |
| `DB_USERNAME` | Usuário do banco | `notification_user` |
| `DB_PASSWORD` | Senha do banco | `secret` |
| `KAFKA_BROKERS` | Endereço do broker | `kafka:9092` |
| `KAFKA_TOPIC_NOTIFICATIONS` | Tópico principal | `notifications` |
| `KAFKA_TOPIC_STATUS` | Tópico de status | `notifications.status` |
| `KAFKA_TOPIC_DLQ` | Tópico DLQ | `notifications.dlq` |
| `KAFKA_GROUP_NOTIFICATIONS` | Consumer group | `notification-group` |
| `REDIS_HOST` | Host do Redis | `redis` |

---

## 🛑 Como parar

```bash
# Para os containers
docker compose down
```

---

## 📁 Estrutura de pastas

```
notification-center/
├── app/
│   ├── Application/
│   │   ├── DTOs/
│   │   └── UseCases/
│   ├── Domain/
│   │   ├── Notification/
│   │   ├── Ports/
│   │   └── Webhook/
│   └── Infrastructure/
│       ├── Channels/
│       ├── Factory/
│       ├── Http/Controllers/
│       ├── Kafka/
│       ├── Repository/
│       └── Webhooks/Processors/
├── docker/
│   ├── nginx/
│   │   └── default.conf
│   ├── php/
│   │   └── Dockerfile
│   └── postgres/
│       └── init.sql
├── tests/
│   ├── Arch/
│   ├── Feature/
│   ├── Integration/
│   └── Unit/
├── docker-compose.yml
└── .env.example
```

---

## 🔗 Dependências

- [infra](https://github.com/seu-usuario/infra) — Infraestrutura compartilhada
- [mateusjunges/laravel-kafka](https://github.com/mateusjunges/laravel-kafka) — Integração Kafka com Laravel
- [pestphp/pest](https://pestphp.com/) — Framework de testes
