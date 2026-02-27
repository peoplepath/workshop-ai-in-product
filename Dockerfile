FROM php:8.4-apache

# Install PHP extensions for MySQL + PostgreSQL support and add PHP Intl extension (requires ICU libraries)
RUN apt-get update \
    && docker-php-ext-install mysqli pdo pdo_mysql \
    && rm -rf /var/lib/apt/lists/*

# Set PHP max_execution_time to 600 seconds, increase log message length and disable var_dump truncation
RUN echo "max_execution_time=600" > /usr/local/etc/php/conf.d/docker-php-config.ini \
    && echo "log_errors_max_len=10240" >> /usr/local/etc/php/conf.d/docker-php-config.ini \
    && echo "xdebug.var_display_max_children=-1" >> /usr/local/etc/php/conf.d/docker-php-config.ini \
    && echo "xdebug.var_display_max_data=-1" >> /usr/local/etc/php/conf.d/docker-php-config.ini \
    && echo "xdebug.var_display_max_depth=-1" >> /usr/local/etc/php/conf.d/docker-php-config.ini \
    && echo "xdebug.show_exception_trace=1" >> /usr/local/etc/php/conf.d/docker-php-config.ini \
    && echo "xdebug.max_stack_frames=-1" >> /usr/local/etc/php/conf.d/docker-php-config.ini

# Ensure Apache serves from the default docroot
WORKDIR /var/www/html
