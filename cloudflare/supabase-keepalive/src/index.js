const REQUEST_TIMEOUT_MS = 10_000;

/**
 * Kirim request ringan ke API Supabase supaya proyek tercatat aktif
 * dan tidak di-pause oleh Supabase free tier.
 *
 * - /rest/v1/       : PostgREST (OpenAPI root), status 200 bila API hidup.
 * - /auth/v1/health : GoTrue health check.
 *
 * Sengaja tidak query tabel aplikasi karena role service_role belum tentu
 * punya GRANT SELECT pada tabel hasil migrasi Laravel.
 *
 * @param {Record<string, string | undefined>} env
 * @returns {Promise<{ ok: true, restStatus: number, authStatus: number, durationMs: number, at: string }>}
 */
async function pingSupabase(env) {
  const supabaseUrl = String(env.SUPABASE_URL ?? '').replace(/\/+$/, '');
  if (supabaseUrl === '') {
    throw new Error('SUPABASE_URL belum diatur di wrangler.jsonc');
  }

  const apiKey = env.SUPABASE_ANON_KEY || env.SUPABASE_SERVICE_ROLE_KEY;
  if (!apiKey) {
    throw new Error(
      'SUPABASE_SERVICE_ROLE_KEY (atau SUPABASE_ANON_KEY) belum diatur. Jalankan: npx wrangler secret put SUPABASE_SERVICE_ROLE_KEY',
    );
  }

  const startedAt = Date.now();
  const headers = {
    apikey: apiKey,
    Authorization: `Bearer ${apiKey}`,
    Accept: 'application/json',
  };

  const [restResponse, authResponse] = await Promise.all([
    fetch(`${supabaseUrl}/rest/v1/`, {
      method: 'GET',
      headers,
      signal: AbortSignal.timeout(REQUEST_TIMEOUT_MS),
    }),
    fetch(`${supabaseUrl}/auth/v1/health`, {
      method: 'GET',
      headers,
      signal: AbortSignal.timeout(REQUEST_TIMEOUT_MS),
    }),
  ]);

  const [restBody, authBody] = await Promise.all([restResponse.text(), authResponse.text()]);

  if (!restResponse.ok) {
    throw new Error(`Supabase REST ${restResponse.status}: ${restBody.slice(0, 300)}`);
  }

  if (!authResponse.ok) {
    throw new Error(`Supabase Auth ${authResponse.status}: ${authBody.slice(0, 300)}`);
  }

  return {
    ok: true,
    restStatus: restResponse.status,
    authStatus: authResponse.status,
    durationMs: Date.now() - startedAt,
    at: new Date().toISOString(),
  };
}

export default {
  async scheduled(controller, env, ctx) {
    try {
      const result = await pingSupabase(env);
      console.log('Supabase keepalive OK', JSON.stringify(result));
    } catch (error) {
      console.error(
        'Supabase keepalive gagal',
        error instanceof Error ? error.message : String(error),
      );
      throw error;
    }
  },

  async fetch(request, env) {
    if (env.PING_SECRET) {
      const url = new URL(request.url);
      const provided = request.headers.get('x-ping-secret') ?? url.searchParams.get('secret');
      if (provided !== env.PING_SECRET) {
        return Response.json({ ok: false, error: 'Unauthorized' }, { status: 401 });
      }
    }

    try {
      const result = await pingSupabase(env);
      return Response.json(result);
    } catch (error) {
      return Response.json(
        { ok: false, error: error instanceof Error ? error.message : String(error) },
        { status: 502 },
      );
    }
  },
};
