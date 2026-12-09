# ---------------------------------------------------------
# Stage 1: Build Vue SPA Application
# Base image locked to node:20-alpine
# ---------------------------------------------------------
FROM node:20-alpine AS build-stage

WORKDIR /app

# Layer Caching: Copy package definitions first
COPY package.json package-lock.json* ./

# Install dependencies cleanly
RUN npm ci

# Copy application source code
COPY . .

# Build argument for API URL with default fallback
ARG VITE_API_URL=http://localhost:8000/api
ENV VITE_API_URL=${VITE_API_URL}

# Build static assets to dist/
RUN npm run build

# ---------------------------------------------------------
# Stage 2: Serve static files using non-root Nginx Alpine
# Base image locked to nginx:1.27-alpine
# ---------------------------------------------------------
FROM nginx:1.27-alpine AS production-stage

# Prepare writable directories for unprivileged nginx user (port 8080)
RUN rm -rf /usr/share/nginx/html/* && \
    mkdir -p /var/cache/nginx /var/log/nginx /etc/nginx/conf.d && \
    touch /tmp/nginx.pid && \
    chown -R nginx:nginx /var/cache/nginx /var/log/nginx /etc/nginx/conf.d /tmp/nginx.pid && \
    sed -i -E 's|(/var)?/run/nginx\.pid|/tmp/nginx.pid|g' /etc/nginx/nginx.conf && \
    sed -i '/^user\s/d' /etc/nginx/nginx.conf

# Copy built static artifacts owned by non-root nginx user (no node_modules!)
COPY --chown=nginx:nginx --from=build-stage /app/dist /usr/share/nginx/html

# Copy custom Nginx configuration (listen 8080)
COPY --chown=nginx:nginx nginx.conf /etc/nginx/conf.d/default.conf

USER nginx

EXPOSE 8080

CMD ["nginx", "-g", "daemon off;"]
