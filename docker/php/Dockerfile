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
    #Adicionando o SQLite3 e o sqlite-dev para permitir a instalação da extensão pdo_sqlite
    sqlite-dev \
    oniguruma-dev \
    zip \
    unzip \
    # git — necessário para o Composer baixar pacotes do GitHub
    git \
    # bash — necessário para rodar scripts dentro do container
    bash \
    # linux-headers — necessário para compilar o Xdebug no Alpine
    linux-headers

# ============================================================
# Instala extensões PHP necessárias
# ============================================================

# pdo_pgsql: extensão para conectar o PHP ao PostgreSQL
# usada pelo Laravel para acessar o banco de dados
# PostgreSQL e SQLite
RUN docker-php-ext-install \
    pdo_pgsql \
    pdo_sqlite \
    mbstring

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
# ============================================================
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# ============================================================
# Define o diretório de trabalho dentro do container
# ============================================================
WORKDIR /var/www/html

# ============================================================
# Copia e instala as dependências do Composer
# ============================================================
COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --optimize-autoloader \
    --no-interaction \
    --no-progress \
    --no-scripts

# ============================================================
# Copia o restante do código da aplicação para dentro do container
# ============================================================
COPY . .

# ============================================================
# Ajusta as permissões das pastas que o Laravel precisa escrever
# ============================================================
RUN chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

# Porta que o PHP-FPM escuta por conexões do Nginx
EXPOSE 9000
