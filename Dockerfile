FROM php:8.3-apache

RUN docker-php-ext-install pdo_mysql \
    && a2enmod rewrite headers \
    && { \
        echo "display_errors=Off"; \
        echo "display_startup_errors=Off"; \
        echo "log_errors=On"; \
        echo "error_log=/dev/stderr"; \
        echo "expose_php=Off"; \
        echo "session.use_strict_mode=1"; \
        echo "session.cookie_httponly=1"; \
        echo "session.cookie_samesite=Lax"; \
    } > /usr/local/etc/php/conf.d/security.ini \
    && { \
        echo "ServerTokens Prod"; \
        echo "ServerSignature Off"; \
    } > /etc/apache2/conf-available/security-hardening.conf \
    && a2enconf security-hardening