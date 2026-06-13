FROM node:22-alpine

ARG UID=0
ARG USR=www-data
ARG GID=0
ARG GRP=www-data

# install shadow tools for usermod/groupmod
RUN apk add --no-cache shadow bash

# ----- GROUP LOGIC -----
RUN set -eux; \
    EXIST_GRP="$(getent group ${GID} | cut -d: -f1 || true)"; \
    if [ -n "$EXIST_GRP" ]; then \
        if [ "$EXIST_GRP" != "$GRP" ]; then \
            groupmod -n "$GRP" "$EXIST_GRP"; \
        fi; \
    else \
        addgroup -g "$GID" "$GRP"; \
    fi

# ----- USER LOGIC -----
RUN set -eux; \
    EXIST_USR="$(getent passwd ${UID} | cut -d: -f1 || true)"; \
    if [ -n "$EXIST_USR" ]; then \
        if [ "$EXIST_USR" != "$USR" ]; then \
            usermod -l "$USR" "$EXIST_USR"; \
            usermod -d "/home/$USR" -m "$USR"; \
        fi; \
    else \
        adduser -D -u "$UID" -G "$GRP" -h "/home/$USR" "$USR"; \
    fi

# Copy entrypoint
COPY ./docker/node/entrypoint.sh /docker/node/entrypoint.sh
RUN chmod +x /docker/node/entrypoint.sh

# Set workdir
WORKDIR /var/www

# Set User
USER $USR

# Expose port
EXPOSE 5173

# Run entrypoint
ENTRYPOINT [ "/docker/node/entrypoint.sh" ]
