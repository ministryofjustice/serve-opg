FROM php:8.4.28-fpm-alpine3.25@sha256:57e11f3282d8978c74629518f5cce25014e8bd9e82f5d3544ca331950b5573c5 AS php-base

# TODO Remove temporary workaround until Alpine ships the patched package
RUN apk update && apk add --upgrade "zlib=1.4-r0"

##############################
# Stage X: Upgrade pinned apk packages (used only as target for pinned upgrades)
##############################
FROM php-base AS upgrade-pinned-apk-packages
WORKDIR /var/www
USER root
COPY serve-web/docker/app/Dockerfile .
COPY scripts/upgrade_apk/check-apk-ver.sh .

CMD sh -c "./check-apk-ver.sh"

FROM php-base AS application

ENV PHP_EXT_DIR=/usr/local/lib/php/extensions/no-debug-non-zts-20190902

RUN apk add --no-cache ${PHPIZE_DEPS}

ARG WITH_XDEBUG=0
RUN if [[ $WITH_XDEBUG = 1 ]] ; then \
  pecl install xdebug-3.1.4  ;\
  docker-php-ext-enable xdebug ; \
  echo "xdebug.mode = develop,debug" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini ; \
  echo "xdebug.discover_client_host = true" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini ; \
  echo "xdebug.client_host = host.docker.internal" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini ; \
  echo "xdebug.start_with_request = yes" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini ; \
  echo "xdebug.log = /tmp/xdebug.log" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini ; \
  echo "xdebug.idekey = PHPSTORM" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini ; \
  fi ;

# Install postgresql drivers
RUN apk add --no-cache postgresql-dev \
  && docker-php-ext-install pdo pdo_pgsql

# Install zip for php
RUN apk add --no-cache \
  libzip-dev \
  zip \
  && docker-php-ext-install zip

RUN apk add --no-cache fcgi

#force upgrade packages
RUN apk update && apk upgrade

WORKDIR /var/www

COPY serve-web/ /var/www/

RUN mkdir -p tmp/screenshots && \
  rm -Rf /var/www/var/cache/* && \
  rm -Rf /var/www/var/log/*

#COMPOSER
RUN cd /var/www && \
  php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');" && \
  php composer-setup.php --version=2.11.0 && \
  php -r "unlink('composer-setup.php');" && \
  chmod +x ./composer.phar && \
  ./composer.phar install --no-interaction --optimize-autoloader && \
  rm ./composer.phar

COPY serve-web/docker/app/serve-opg.ini /usr/local/etc/php/conf.d/
COPY serve-web/docker/app/www.conf /usr/local/etc/php-fpm.d/www.conf
COPY serve-web/docker/app/health-check.sh /usr/local/bin/health-check.sh
RUN chmod +x /usr/local/bin/health-check.sh

RUN mkdir -p certs \
 && chmod 755 certs \
 && wget -O certs/eu-west-1-bundle.pem https://truststore.pki.rds.amazonaws.com/eu-west-1/eu-west-1-bundle.pem

RUN mkdir -p var /tmp/app-logs && chown -R www-data:www-data var /tmp/app-logs

ENV TIMEOUT=30

CMD ["/bin/ash", "-c", "php bin/console doctrine:migrations:migrate --no-interaction && \
  php bin/console doctrine:migrations:up-to-date && \
  php-fpm"]
