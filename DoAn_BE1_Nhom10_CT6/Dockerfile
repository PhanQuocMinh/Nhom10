FROM php:8.2-apache

# Cài đặt extension mysqli & pdo_mysql cho PHP
RUN docker-php-ext-install mysqli pdo pdo_mysql

# Kích hoạt module rewrite Apache
RUN a2enmod rewrite

# Sao chép mã nguồn vào container
COPY . /var/www/html/

# Phân quyền cho www-data
RUN chown -R www-data:www-data /var/www/html

EXPOSE 80
CMD ["apache2-foreground"]
