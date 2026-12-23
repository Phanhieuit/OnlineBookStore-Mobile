let session: { token: string; flush: () => Promise<void> } | null = null;

export function registerSyncSession(token: string, flush: () => Promise<void>): () => void {
  const current = { token, flush };
  session = current;
  return () => { if (session === current) session = null; };
}

export async function flushAccountSync(token: string): Promise<void> {
  if (session?.token === token) await session.flush();
}
