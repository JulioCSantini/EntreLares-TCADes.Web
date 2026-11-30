<script>
  let { search = $bindable(''), category = $bindable(''), onsubmit } = $props();
</script>

<form onsubmit={(event) => { event.preventDefault(); onsubmit?.(); }} class="flex flex-col gap-2 rounded-2xl border border-stone-200 bg-white p-3 sm:flex-row">
  <input bind:value={search} placeholder="Buscar produtos" class="flex-1 rounded-xl border border-stone-300 px-3 py-2" />
  <select bind:value={category} class="rounded-xl border border-stone-300 px-3 py-2">
    <option value="">Todas as categorias</option><option value="racao">Ração</option><option value="acessorios">Acessórios</option><option value="remedios">Remédios</option><option value="brinquedos">Brinquedos</option><option value="higiene">Higiene</option>
  </select>
  <button type="submit" class="rounded-xl bg-amber-700 px-4 py-2 font-bold text-white">Filtrar</button>
</form>
