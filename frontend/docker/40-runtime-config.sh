#!/bin/sh
# Writes the Angular runtime config from the API_BASE_URL environment variable.
set -eu
api_base_url="${API_BASE_URL:-/api}"
printf '{ "apiBaseUrl": "%s" }\n' "$api_base_url" > /usr/share/nginx/html/config.json
echo "runtime config: apiBaseUrl=$api_base_url"
