const fs = require('node:fs');
const path = require('node:path');
const Module = require('node:module');
const ts = require('typescript');

// Execute the actual TypeScript services against a local HTTP server.
// Only device storage/platform APIs are replaced; Axios and the stores are real.
const root = path.resolve(__dirname, '..');
const values = new Map();
global.__DEV__ = false;
global.window = { location: { protocol: 'http:', hostname: '127.0.0.1' }, localStorage: {
  getItem: (key) => values.get(key) ?? null, setItem: (key, value) => values.set(key, value), removeItem: (key) => values.delete(key),
}};
const asyncStorage = { getItem: async (key) => values.get(key) ?? null,
  setItem: async (key, value) => values.set(key, value), removeItem: async (key) => values.delete(key) };
const originalLoad = Module._load;
const originalResolve = Module._resolveFilename;
Module._load = function (name, ...args) {
  if (name === '@/components/common/ToastBanner') return { showToast: () => {} };
  if (name === 'react-native') return { Platform: { OS: 'web', select: (options) => options.web ?? options.default } };
  if (name === 'expo-constants') return { expoConfig: null };
  if (name === 'expo-secure-store') return {};
  if (name === '@react-native-async-storage/async-storage') return asyncStorage;
  return originalLoad.call(this, name, ...args);
};
Module._resolveFilename = function (name, ...args) {
  if (name.startsWith('@/assets/')) name = path.join(root, name.slice(2));
  else if (name.startsWith('@/')) name = path.join(root, 'src', name.slice(2));
  return originalResolve.call(this, name, ...args);
};
require.extensions['.ts'] = (module, filename) => module._compile(ts.transpileModule(fs.readFileSync(filename, 'utf8'), {
  compilerOptions: { module: ts.ModuleKind.CommonJS, target: ts.ScriptTarget.ES2022, esModuleInterop: true },
}).outputText, filename);
require.extensions['.jpg'] = (module, filename) => { module.exports = filename; };


module.exports = { values };
