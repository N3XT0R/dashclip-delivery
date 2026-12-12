FROM php:8.5-fpm
RUN apt-get update \
    && apt-get install -y curl zip npm libzip-dev zlib1g-dev unzip libpng-dev \
    libjpeg-dev libwebp-dev libfreetype6-dev git mariadb-client libmagickwand-dev openssh-client \
    xz-utils \
    --no-install-recommends
# --- FFmpeg 9 (laravel-ffmpeg 9 requires FFmpeg/FFprobe 9.0 or later; Debian packages are older) ---
ARG FFMPEG_BUILD=ffmpeg-n9.1-latest-linux64-gpl-9.1
RUN curl -fsSL "https://github.com/BtbN/FFmpeg-Builds/releases/download/latest/${FFMPEG_BUILD}.tar.xz" \
        | tar -xJ -C /tmp \
    && install -m 0755 "/tmp/${FFMPEG_BUILD}/bin/ffmpeg" "/tmp/${FFMPEG_BUILD}/bin/ffprobe" /usr/bin/ \
    && rm -rf "/tmp/${FFMPEG_BUILD}"
# --- GPG + Git-Support für signierte Commits ---
RUN apt-get update && \
    apt-get install -y --no-install-recommends \
        gnupg \
        gpg-agent \
        git \
        pinentry-curses
RUN docker-php-ext-install pdo_mysql zip \
    && pecl install imagick \
    && pecl install xdebug \
    && pecl install redis \
    && docker-php-ext-enable xdebug \
    && docker-php-ext-enable imagick \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install gd \
    && docker-php-ext-install pcntl \
    && docker-php-ext-install intl \
    && docker-php-ext-install ftp \
    && docker-php-ext-enable redis \
    && curl -sS https://getcomposer.org/installer \
                 | php -- --install-dir=/usr/local/bin --filename=composer \
COPY docker/php/conf.d/opcache.ini /usr/local/etc/php/conf.d/opcache.ini
COPY docker/php/conf.d/php.ini     /usr/local/etc/php/conf.d/php.ini
COPY docker/php-fpm/www.conf /usr/local/etc/php-fpm.d/www.conf

ARG UID=1000
ARG GID=1000

RUN addgroup --gid $GID appgroup \
    && adduser --uid $UID --gid $GID --disabled-password --gecos "" appuser

USER appuser
