<script>
  import { api } from '../lib/services/api.js';
  import { setSession } from '../lib/stores/auth.js';
  let login = $state(''); let password = $state(''); let error = $state(''); let loading = $state(false);

  async function submit() {
    loading = true; error = '';
    try { const data = await api('/login', { method: 'POST', body: JSON.stringify({ login, password }) }); setSession(data.token, data.user); window.location.hash = '/pets'; }
    catch (e) { error = e.errors?.login?.[0] || e.message; }
    finally { loading = false; }
  }
</script>

<main class="mx-auto grid min-h-[70vh] max-w-md place-items-center px-4"><form onsubmit={(e) => { e.preventDefault(); submit(); }} class="grid w-full gap-4 rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
  <h1 class="text-2xl font-black text-amber-800">Entrar no EntreLares</h1>
  {#if error}<p class="rounded-xl bg-red-50 p-3 text-sm text-red-700">{error}</p>{/if}
  <label>E-mail ou CPF<input bind:value={login} required class="mt-1 w-full rounded-xl border px-3 py-2" /></label>
  <label>Senha<input bind:value={password} type="password" required class="mt-1 w-full rounded-xl border px-3 py-2" /></label>
  <button disabled={loading} class="rounded-xl bg-amber-700 py-3 font-bold text-white">{loading ? 'Entrando...' : 'Entrar'}</button>
  <a href="#/cadastro" class="text-center text-sm text-amber-800">Criar conta</a>
</form></main>
