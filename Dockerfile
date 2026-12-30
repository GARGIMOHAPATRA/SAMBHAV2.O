FROM php:8.2-apache

RUN docker-php-ext-install pdo pdo_mysql mysqli && a2enmod rewrite headers expires deflate

# Permanent browser + Cloudflare edge caching for heavy 3D avatar, images, CSS & JS
# (Reloads Megan.glb in <1s instead of re-downloading 60 MB on every refresh!)
RUN printf '<IfModule mod_headers.c>\n\
  <FilesMatch "\\.(glb|gltf|jpg|jpeg|png|webp|svg|ico|woff2|mp4)$">\n\
    Header set Cache-Control "public, max-age=31536000, immutable"\n\
  </FilesMatch>\n\
  <FilesMatch "\\.(css|js)$">\n\
    Header set Cache-Control "public, max-age=2592000"\n\
  </FilesMatch>\n\
</IfModule>\n\
<IfModule mod_deflate.c>\n\
  AddOutputFilterByType DEFLATE text/html text/plain text/css application/javascript application/json image/svg+xml\n\
</IfModule>\n' > /etc/apache2/conf-enabled/sambhav-perf.conf

COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html/

# Cloud env defaults (local XAMPP stays untouched at /sambhav)
ENV SAMBHAV_BASE_URL=""
EXPOSE 80
CMD ["apache2-foreground"]
