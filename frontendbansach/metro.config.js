const { getDefaultConfig } = require('expo/metro-config');
const { createDevApiProxy } = require('./scripts/dev-api-proxy.cjs');

const config = getDefaultConfig(__dirname);
const previousMiddleware = config.server.enhanceMiddleware;
const proxy = createDevApiProxy(process.env.BOOKSTORE_BACKEND_URL || 'http://127.0.0.1:8000');

config.server.enhanceMiddleware = (middleware, server) => {
  const nextMiddleware = previousMiddleware ? previousMiddleware(middleware, server) : middleware;
  return (req, res, next) => proxy(req, res, () => nextMiddleware(req, res, next));
};

module.exports = config;
