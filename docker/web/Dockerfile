# System under test: OpenCart 4.1.0.4, pinned by commit so every build tests the same code.
FROM php:8.3-apache

ARG OPENCART_COMMIT=3b0597ec91cae3de040a63fee3834a6d910372ea

RUN apt-get update \
 && apt-get install -y --no-install-recommends \
      libfreetype6-dev libjpeg62-turbo-dev libpng-dev libzip-dev unzip git mariadb-client \
 && docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install -j"$(nproc)" gd mysqli zip opcache \
 && pecl install xdebug \
 && rm -rf /var/lib/apt/lists/*
# Xdebug is installed but NOT enabled: it would distort performance results.
# The coverage command loads it explicitly (see tools/coverage.sh).

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# SUT source. The unmodified tree stays in /opt/opencart for static analysis.
RUN curl -fsSL "https://codeload.github.com/opencart/opencart/tar.gz/${OPENCART_COMMIT}" -o /tmp/oc.tgz \
 && mkdir -p /opt/opencart && tar -xzf /tmp/oc.tgz -C /opt/opencart --strip-components=1 \
      --exclude='*/tools/daux.io' --exclude='*/docs' \
 && rm /tmp/oc.tgz \
 && rm -rf /var/www/html && cp -r /opt/opencart/upload /var/www/html \
 && mv /var/www/html/system/storage /var/www/storage \
 && chown -R www-data:www-data /var/www

# Test and static-analysis tools (locked versions).
COPY composer.json composer.lock* /opt/vv/
RUN cd /opt/vv && composer install --no-interaction --no-progress

COPY docker/web/php.ini /usr/local/etc/php/conf.d/opencart.ini
COPY docker/web/ports.conf /etc/apache2/ports.conf
RUN sed -i 's/\*:80/*:8411/' /etc/apache2/sites-available/000-default.conf \
 && echo 'ServerName localhost' >> /etc/apache2/apache2.conf && a2enmod rewrite
COPY docker/web/entrypoint.sh /usr/local/bin/vv-entrypoint

WORKDIR /vv
ENTRYPOINT ["bash", "/usr/local/bin/vv-entrypoint"]
CMD ["apache2-foreground"]
