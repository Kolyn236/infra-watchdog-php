FROM php:8.2-cli-bookworm

ENV DEBIAN_FRONTEND=noninteractive
ENV COMPOSER_HOME=/tmp/composer
ENV COMPOSER_CACHE_DIR=/tmp/composer/cache

RUN apt-get update \
  && apt-get install -y --no-install-recommends \
    bash \
    ca-certificates \
    curl \
    git \
    unzip \
    zip \
    libzip-dev \
    libpq-dev \
  && docker-php-ext-install -j"$(nproc)" \
    zip \
    pdo_mysql \
    pdo_pgsql \
  && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /app

CMD ["bash"]
