FROM php:8.3-apache
RUN docker-php-ext-install pdo_mysql \
    && printf "display_errors=Off\nlog_errors=On\nexpose_php=Off\nerror_reporting=E_ALL\n" > /usr/local/etc/php/conf.d/security.ini \
    && printf "ServerTokens Prod\nServerSignature Off\n" > /etc/apache2/conf-available/z-hardening.conf \
    && a2enconf z-hardening \
    && mkdir -p /var/www/storage \
    && chown -R www-data:www-data /var/www/storage \
    && chmod 750 /var/www/storage
