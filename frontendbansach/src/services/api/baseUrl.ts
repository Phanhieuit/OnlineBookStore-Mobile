interface ApiUrlOptions {
  configuredUrl?: string;
  development: boolean;
  platform: string;
  webOrigin?: string;
  hostUri?: string | null;
}

export function resolveApiBaseUrl(options: ApiUrlOptions): string {
  const configured = options.configuredUrl?.trim();
  if (configured) return configured.replace(/\/$/, '');

  if (options.development) {
    if (options.platform === 'web' && options.webOrigin) return `${options.webOrigin}/api`;
    if (options.hostUri) {
      const metro = new URL(options.hostUri.includes('://') ? options.hostUri : `http://${options.hostUri}`);
      return `${metro.origin}/api`;
    }
  }

  if (options.platform === 'web' && options.webOrigin) {
    const origin = new URL(options.webOrigin);
    return `${origin.protocol}//${origin.hostname}:8000/api`;
  }
  if (options.hostUri) return `http://${new URL(`http://${options.hostUri}`).hostname}:8000/api`;
  return options.platform === 'android' ? 'http://10.0.2.2:8000/api' : 'http://127.0.0.1:8000/api';
}
