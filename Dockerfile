FROM php:8.3-cli-alpine
WORKDIR /app
COPY . /app
RUN mkdir -p /app/data && chown -R www-data:www-data /app/data
ENV TZ=America/Sao_Paulo PORT=8080
USER www-data
EXPOSE 8080
CMD ["sh", "-c", "php -S 0.0.0.0:${PORT} -t public public/index.php"]
