#!/bin/sh
# Print a Laravel APP_KEY for Railway variables (run locally).
set -eu
php -r "echo 'base64:'.base64_encode(random_bytes(32)), PHP_EOL;"
