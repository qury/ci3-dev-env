FROM php:7.4-fpm-alpine

COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/

RUN install-php-extensions redis xdebug pgsql pdo_pgsql sqlsrv pdo_sqlsrv xsl @composer

RUN apk add --no-cache nginx libcap

RUN addgroup -g 1000 -S app && adduser -u 1000 -S app -G app

RUN sed -i 's/user = www-data/user = app/g; s/group = www-data/group = app/g' /usr/local/etc/php-fpm.d/www.conf

RUN sed -i 's/user nginx/user app/g' /etc/nginx/nginx.conf

RUN mkdir -p /var/log/nginx /var/lib/nginx/tmp /var/run/nginx \
    && chown -R app:app /var/log/nginx /var/lib/nginx /var/run/nginx

RUN setcap 'cap_net_bind_service=+ep' /usr/sbin/nginx

COPY docker/nginx.conf /etc/nginx/http.d/default.conf
COPY docker/xdebug.ini /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini
COPY docker/opcache.ini /usr/local/etc/php/conf.d/docker-php-ext-opcache.ini
COPY docker/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

WORKDIR /app

USER app

EXPOSE 80

ENTRYPOINT ["/entrypoint.sh"]
