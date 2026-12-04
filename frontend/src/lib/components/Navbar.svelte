<script>
  import { onMount } from 'svelte';
  import { api } from '../services/api.js';
  import { auth, clearSession, updateUser } from '../stores/auth.js';
  let state = $state({ user: null });
  let points = $state(null);
  let pointsError = $state('');
  let pointsLoaded = false;
  auth.subscribe((value) => {
    state = value;
    if (pointsLoaded && value.user) points = value.user.points ?? 0;
  });

  async function refreshUser() {
    if (!state.user) return;

    try {
      const data = await api('/me');
      pointsLoaded = true;
      updateUser(data.user);
      points = data.user.points ?? 0;
      pointsError = '';
    } catch (error) {
      pointsError = error.message;
    }
  }

  onMount(() => {
    refreshUser();
    window.addEventListener('focus', refreshUser);
    return () => window.removeEventListener('focus', refreshUser);
  });

  function logout() {
    clearSession();
    window.location.hash = '/login';
  }
</script>

<nav class="sticky top-0 z-40 border-b border-stone-200 bg-white/95 backdrop-blur">
  <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
    <a href="#/" class="text-xl font-black text-amber-800">EntreLares</a>
    <div class="flex items-center gap-3 text-sm">
      {#if state.user}
        <a href="#/pets" class="hover:text-amber-700">Pets</a>
        <a href="#/loja" class="hover:text-amber-700">Loja</a>
        {#if state.user.role?.name === 'CADASTRADO'}
          {#if pointsError}
            <span class="text-red-600" role="status" title={pointsError}>Saldo indisponível</span>
          {:else}
            <a href="#/trocar-pontos" class="rounded-full bg-amber-100 px-3 py-1 font-bold text-amber-800">{points === null ? '...' : points} pts</a>
          {/if}
          <a href="#/carrinho">Carrinho</a>
          <a href="#/pedidos">Pedidos</a>
        {:else if state.user.role?.name === 'VENDEDOR'}
          <a href="#/painel-vendedor">Painel vendedor</a>
        {:else if state.user.role?.name === 'VISTORIADOR'}
          <a href="#/painel-vistoriador">Painel vistoriador</a>
        {:else if state.user.role?.name === 'ADMINISTRADOR'}
          <a href="#/painel-admin">Administração</a>
        {/if}
        <a href="#/perfil">Perfil</a>
        <button onclick={logout} class="text-stone-500">Sair</button>
      {:else}
        <a href="#/login" class="font-bold text-amber-800">Entrar</a>
      {/if}
    </div>
  </div>
</nav>
