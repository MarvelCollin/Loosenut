#!/bin/sh
set -e
cd /var/www/html
until wp db check >/dev/null 2>&1; do sleep 2; done
if ! wp core is-installed 2>/dev/null; then
  wp core install --url="$WP_URL" --title="Loosenut Bike Clinic" --admin_user="$WP_ADMIN_USER" --admin_password="$WP_ADMIN_PASSWORD" --admin_email="$WP_ADMIN_EMAIL" --skip-email
fi
wp option update blogdescription "Bike repair and servicing in Davis, California"
wp option update timezone_string "America/Los_Angeles"
wp option update date_format "F j, Y"
wp option update time_format "g:i a"
wp option update start_of_week 1
wp rewrite structure '/%postname%/' --hard
wp theme install hello-elementor --activate
wp theme activate loosenut
wp plugin install elementor woocommerce woocommerce-gateway-stripe woocommerce-paypal-payments contact-form-7 seo-by-rank-math limit-login-attempts-reloaded cache-enabler --activate
wp plugin activate loosenut-booking
wp plugin delete akismet hello 2>/dev/null || true
wp theme delete twentytwentythree twentytwentyfour 2>/dev/null || true
for f in /scripts/setup-*.php; do echo "== $f"; wp eval-file "$f"; done
wp elementor flush-css 2>/dev/null || true
wp cache-enabler clear 2>/dev/null || true
wp rewrite flush --hard
echo done
