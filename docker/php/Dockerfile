# ============================================================
# Dockerfile - notification-center
# Imagem base para os containers app e worker
# O container app usa: php-fpm (servidor HTTP)
# O container worker usa: php artisan kafka:consume (consumer Kafka)
# Ambos usam esta mesma imagem — só o comando muda no docker-compose
# ============================================================

# Imagem base: PHP 8.3 com FPM (FastCGI Process Manager)
# FPM = gerenciador de processos PHP que o Nginx usa para processar requisições
# alpine = versão minimalista do Linux, menor e mais segura
FROM php:8.3-fpm-alpine

# ============================================================
# Instala dependências do sistema operacional
# ============================================================
RUN apk add --no-cache \
    # Biblioteca do Kafka para C/C++ — necessária para a extensão rdkafka do PHP
    librdkafka \
    librdkafka-dev \
    # Biblioteca do PostgreSQL — necessária para a extensão pdo_pgsql do PHP
    postgresql-dev \
    # Ferramentas necessárias para compilar extensões PHP
    $PHPIZE_DEPS \
    # zip/unzip — necessário para o Composer instalar pacotes
    zip \
    unzip \
    # git — necessário para o Composer baixar pacotes do GitHub
    git \
    # bash — necessário para rodar scripts dentro do container
    bash

# ============================================================
# Instala extensões PHP necessárias
# ============================================================

# pdo_pgsql: extensão para conectar o PHP ao PostgreSQL
# usada pelo Laravel para acessar o banco de dados
RUN docker-php-ext-install pdo_pgsql

# rdkafka: extensão para o PHP se comunicar com o Kafka
# usada pelo NotificationProducer e NotificationConsumer
RUN pecl install rdkafka \
    && docker-php-ext-enable rdkafka

# opcache: melhora a performance do PHP em produção
# guarda o bytecode compilado em memória — evita recompilar a cada requisição
RUN docker-php-ext-install opcache

# pcntl: permite controle de processos e sinais no PHP
# necessário para o worker kafka encerrar graciosamente (SIGTERM, SIGINT)
RUN docker-php-ext-install pcntl

# ============================================================
# Instala o Composer
# Usa multi-stage copy para não precisar instalar o Composer manualmente
# --from=composer:latest = copia o binário da imagem oficial do Composer
# ============================================================
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# ============================================================
# Define o diretório de trabalho dentro do container
# Todos os comandos seguintes serão executados a partir daqui
# É o mesmo caminho mapeado no volume do docker-compose
# ============================================================
WORKDIR /var/www/html

# ============================================================
# Copia e instala as dependências do Composer
#
# Por que copiar só o composer.json e composer.lock primeiro?
# Docker usa cache por camadas — se o composer.json não mudou,
# o "composer install" não roda novamente ao rebuildar a imagem.
# Isso torna o build muito mais rápido no dia a dia.
# ============================================================
COPY composer.json composer.lock ./

RUN composer install \
    # não instala pacotes de desenvolvimento (phpunit, pest, etc.) em produção
    --no-dev \
    # otimiza o autoloader para produção (mais rápido)
    --optimize-autoloader \
    # não faz perguntas interativas durante a instalação
    --no-interaction \
    # não mostra barra de progresso (melhor para logs de CI/CD)
    --no-progress

# ============================================================
# Copia o restante do código da aplicação para dentro do container
#
# Em desenvolvimento: o volume do docker-compose sobrescreve isso
# (bind mount: .:/var/www/html), permitindo hot reload sem rebuild.
#
# Em produção: remove o volume e o código fica apenas na imagem,
# garantindo imutabilidade e rastreabilidade das versões.
# ============================================================
COPY . .

# ============================================================
# Ajusta as permissões das pastas que o Laravel precisa escrever
# storage/: logs, cache, sessões, uploads
# bootstrap/cache/: cache de configuração e rotas
# ============================================================
RUN chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

# Porta que o PHP-FPM escuta por conexões do Nginx
EXPOSE 9000