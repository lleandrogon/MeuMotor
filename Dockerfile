# Imagem base do app: PHP 8.2 com Apache, na variante Debian Bookworm.
# Este estágio é reutilizado tanto para instalar dependências quanto para executar o site.
FROM php:8.2-apache-bookworm AS php-runtime

# Porta que o Apache escuta no Render e diretório público padrão do Laravel.
ENV PORT=10000 \
    APACHE_DOCUMENT_ROOT=/var/www/html/public

# Instala bibliotecas de sistema necessárias para compilar extensões PHP.
# libpq habilita PostgreSQL; zip e GD atendem ao Excel; ICU, Oniguruma e cURL
# dão suporte às extensões intl, mbstring e curl. As extensões instaladas incluem
# também bcmath, exif, opcache e pcntl, usadas pelo Laravel e pelas dependências.
# -j"$(nproc)" compila em paralelo usando os processadores disponíveis.
# Também habilita os módulos do Apache e configura a porta e a pasta public do Laravel.
# A última etapa remove o cache do apt para reduzir o tamanho da imagem.
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libcurl4-openssl-dev \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libonig-dev \
        libpng-dev \
        libpq-dev \
        libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        curl \
        exif \
        gd \
        intl \
        mbstring \
        opcache \
        pcntl \
        pdo_pgsql \
        zip \
    && a2enmod headers rewrite \
    && sed -ri 's/^Listen 80$/Listen 10000/' /etc/apache2/ports.conf \
    && sed -ri 's/<VirtualHost \*:80>/<VirtualHost *:10000>/' /etc/apache2/sites-available/000-default.conf \
    && sed -ri 's#DocumentRoot /var/www/html#DocumentRoot /var/www/html/public#' /etc/apache2/sites-available/000-default.conf \
    && printf '\n<Directory /var/www/html/public>\n    AllowOverride All\n    Require all granted\n</Directory>\n' >> /etc/apache2/apache2.conf \
    && printf '\nServerName localhost\n' >> /etc/apache2/apache2.conf \
    && rm -rf /var/lib/apt/lists/*

# Informa que o container disponibiliza HTTP pela porta 10000.
EXPOSE 10000

# Estágio de dependências PHP. Usa a mesma imagem e extensões do container final.
FROM php-runtime AS dependencies

# Define a pasta raiz da aplicação dentro do container.
WORKDIR /var/www/html

# Copia o executável do Composer da imagem oficial, sem instalar Composer pelo apt.
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# Copia os arquivos de dependências e o código necessário para o Composer carregar o Laravel.
COPY composer.json composer.lock artisan ./
COPY app ./app
COPY bootstrap ./bootstrap
COPY config ./config
COPY database ./database
COPY lang ./lang
COPY public ./public
COPY resources ./resources
COPY routes ./routes

# Cria pastas graváveis usadas pelo Laravel e instala somente dependências de produção.
# O autoloader otimizado acelera a localização das classes no ambiente publicado.
RUN mkdir -p bootstrap/cache storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/private storage/app/public \
    && composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

# Estágio Node separado para compilar CSS e JavaScript sem incluir Node na imagem final.
FROM node:22-bookworm-slim AS assets

# Define a pasta de trabalho para a compilação do Vite.
WORKDIR /app

# Copia os manifests do npm e instala exatamente as versões registradas no lockfile.
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

# Copia a configuração e os fontes do Vite, além do vendor necessário pelo Tailwind/Flux.
COPY vite.config.js ./
COPY public ./public
COPY resources ./resources
COPY --from=dependencies /var/www/html/vendor ./vendor

# Compila os assets prontos para produção em public/build.
RUN npm run build

# Estágio final: mantém PHP e Apache, mas não traz Node nem ferramentas de build.
FROM php-runtime AS app

# Define a raiz da aplicação que o Apache servirá.
WORKDIR /var/www/html

# Copia código, configuração, views, rotas e dependências PHP já instaladas.
COPY --from=dependencies /var/www/html/app ./app
COPY --from=dependencies /var/www/html/artisan ./artisan
COPY --from=dependencies /var/www/html/bootstrap ./bootstrap
COPY --from=dependencies /var/www/html/composer.json ./composer.json
COPY --from=dependencies /var/www/html/config ./config
COPY --from=dependencies /var/www/html/database ./database
COPY --from=dependencies /var/www/html/lang ./lang
COPY --from=dependencies /var/www/html/public ./public
COPY --from=dependencies /var/www/html/resources ./resources
COPY --from=dependencies /var/www/html/routes ./routes
COPY --from=dependencies /var/www/html/vendor ./vendor

# Inclui os arquivos CSS e JavaScript que o Vite compilou no estágio assets.
COPY --from=assets /app/public/build ./public/build

# Prepara diretórios graváveis e transfere a propriedade deles ao usuário do Apache.
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/private storage/app/public bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

# Inicia o Apache em primeiro plano para o container permanecer ativo.
CMD ["apache2-foreground"]
