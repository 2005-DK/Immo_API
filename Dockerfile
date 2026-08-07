FROM richarvey/nginx-php-fpm:latest

COPY . .

ENV SKIP_COMPOSER 1
ENV WEBROOT /var/www/html/public
ENV PHP_ERRORS_STDERR 1
ENV REAL_IP_HEADER 1
ENV APP_ENV production
ENV APP_DEBUG false
ENV LOG_CHANNEL stderr
ENV COMPOSER_ALLOW_SUPERUSER 1

RUN chmod +x /var/www/html/scripts/00-laravel-deploy.sh

# RUN_SCRIPTS auto-discovery does not reliably trigger our deploy script on
# this base image, so we run it explicitly before handing off to the
# image's own entrypoint (which starts nginx + php-fpm).
CMD ["/bin/bash", "-c", "/var/www/html/scripts/00-laravel-deploy.sh && exec /start.sh"]
