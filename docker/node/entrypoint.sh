#!/bin/sh
set -e

echo "Node entrypoint starting..."
echo "APP_ENV=${APP_ENV:-local}"

# Set Default Env
APP_ENV=${APP_ENV:-local}

# Directory
cd /var/www

# Install dependencies
echo "Running npm install..."
npm install

# Npm Mode
if [ "$APP_ENV" = "production" ]; then
  echo "Running production build..."
  npm run build
  rm -f public/hot
else
  echo "Running dev server..."
  npm run dev -- --host --port 5173 --strictPort
fi

# Standby node
tail -f /dev/null
