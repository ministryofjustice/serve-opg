FROM php:8.4.28-fpm-alpine3.25@sha256:57e11f3282d8978c74629518f5cce25014e8bd9e82f5d3544ca331950b5573c5

ENV APP_DIR /var/www/app
RUN mkdir -p $APP_DIR
WORKDIR $APP_DIR

COPY index.php /var/www/app/index.php

EXPOSE 8081
WORKDIR /var/www/app

CMD ["php", "-S", "0.0.0.0:8081", "-t", ".", "index.php"]
