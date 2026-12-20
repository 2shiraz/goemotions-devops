# syntax=docker/dockerfile:1

# --- Stage 1: build the Angular production bundle ----------------------------
FROM node:24-bookworm-slim AS build
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY angular.json tsconfig.json tsconfig.app.json ./
COPY src/ ./src/
COPY public/ ./public/
RUN npm run build

# --- Stage 2: serve with Nginx ------------------------------------------------
FROM nginx:1.29-alpine
ENV BACKEND_UPSTREAM=http://backend-php:8080 \
    API_BASE_URL=/api
COPY docker/default.conf.template /etc/nginx/templates/default.conf.template
COPY --chmod=755 docker/40-runtime-config.sh /docker-entrypoint.d/40-runtime-config.sh
COPY --from=build /app/dist/frontend/browser/ /usr/share/nginx/html/
EXPOSE 80
