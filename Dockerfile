FROM php:8.4-fpm-alpine

# Cài đặt các thư viện hệ thống cần thiết cho Laravel, MySQL và RabbitMQ
RUN apk add --no-cache \
    bash \
    mysql-client \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    libzip-dev \
    zip \
    unzip \
    git \
    curl

# Cài đặt extension PHP bắt buộc cho đồ án của bạn
RUN docker-php-ext-install pdo_mysql bcmath sockets zip gd

# Cài đặt Composer phiên bản mới nhất
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY . .

# Ép cài đặt bỏ qua kiểm tra cấu hình khắt khe
RUN composer install --no-interaction --no-plugins --no-scripts --optimize-autoloader --ignore-platform-reqs

EXPOSE 80
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=80"]
