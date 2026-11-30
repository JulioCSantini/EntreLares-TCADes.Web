<script>
  import { auth, clearSession } from '../stores/auth.js';
  let state;
  auth.subscribe((value) => state = value);

  function logout() {
    clearSession();
    window.location.hash = '/login';
  }
</script>

<nav class="sticky top-0 z-40 border-b border-stone-200 bg-white/95 backdrop-blur">
  <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
    <a href="#/" class="text-xl font-black text-amber-800">EntreLares</a>
    <div class="flex items-center gap-3 text-sm">
      <a href="#/pets" class="hover:text-amber-700">Pets</a>
      <a href="#/loja" class="hover:text-amber-700">Loja</a>
      {#if state.user}
        <a href="#/trocar-pontos" class="rounded-full bg-amber-100 px-3 py-1 font-bold text-amber-800">{state.user.points ?? 0} pts</a>
        <a href="#/perfil">Perfil</a>
        <button onclick={logout} class="text-stone-500">Sair</button>
      {:else}
        <a href="#/login" class="font-bold text-amber-800">Entrar</a>
      {/if}
    </div>
  </div>
</nav>
