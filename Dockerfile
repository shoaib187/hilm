# Official Moodle HQ PHP 8.3 + Apache base (all Moodle PHP extensions pre-installed)
FROM moodlehq/moodle-php-apache:8.3

# Recommended Moodle PHP settings
RUN { \
      echo 'max_input_vars = 5000'; \
      echo 'upload_max_filesize = 128M'; \
      echo 'post_max_size = 128M'; \
      echo 'memory_limit = 512M'; \
      echo 'max_execution_time = 300'; \
    } > /usr/local/etc/php/conf.d/hilm-moodle.ini

# Install Moodle 4.5 LTS directly from official Moodle GitHub archive
RUN apt-get update && apt-get install -y --no-install-recommends curl unzip postgresql-client \
    && rm -rf /var/lib/apt/lists/* \
    && curl -fSL https://github.com/moodle/moodle/archive/refs/heads/MOODLE_405_STABLE.zip -o /tmp/moodle.zip \
    && unzip -q /tmp/moodle.zip -d /tmp \
    && rm -rf /var/www/html/* \
    && mv /tmp/moodle-MOODLE_405_STABLE/* /var/www/html/ \
    && rm -rf /tmp/moodle.zip /tmp/moodle-MOODLE_405_STABLE \
    && mkdir -p /var/www/moodledata \
    && chown -R www-data:www-data /var/www/html /var/www/moodledata

COPY docker-entrypoint.sh /usr/local/bin/hilm-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/hilm-entrypoint.sh && chmod +x /usr/local/bin/hilm-entrypoint.sh

EXPOSE 80
ENTRYPOINT ["/usr/local/bin/hilm-entrypoint.sh"]
CMD ["apache2-foreground"]
