FROM node:22-alpine AS ui
WORKDIR /ui
COPY package.json vite.config.js ./
COPY resources resources
RUN npm install && npm run build

FROM php:8.3-cli
RUN apt-get update && apt-get install -y libpq-dev unzip git && docker-php-ext-install pdo_pgsql
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY . .
COPY --from=ui /ui/public/build public/build
RUN cp .env.example .env && composer install --no-interaction && php artisan key:generate
