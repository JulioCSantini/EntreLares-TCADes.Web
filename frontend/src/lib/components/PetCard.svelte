<script>
  let { pet, onAdopt, canAdopt = false, currentUserId } = $props();
</script>

<article class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm">
  <img src={pet.photo_url?.startsWith('/') ? `http://localhost:8000${pet.photo_url}` : pet.photo_url} alt={pet.name} class="h-48 w-full object-cover" />
  <div class="grid gap-2 p-4">
    <div class="flex items-center justify-between"><h2 class="text-lg font-bold">{pet.name}</h2><span class="text-xs font-bold text-amber-700">{pet.status}</span></div>
    <p class="text-sm text-stone-600">{pet.breed} · {pet.location}</p>
    {#if canAdopt && pet.status === 'DISPONIVEL' && pet.registered_by !== currentUserId}
      <button onclick={() => onAdopt?.(pet)} class="rounded-xl bg-amber-700 px-3 py-2 font-bold text-white">Adotar</button>
    {/if}
  </div>
</article>
