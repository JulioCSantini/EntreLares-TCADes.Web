<script>
  import Navbar from '../lib/components/Navbar.svelte'; import PetCard from '../lib/components/PetCard.svelte';
  import { api } from '../lib/services/api.js'; import { pets } from '../lib/stores/lists.js'; import { petFilters } from '../lib/stores/filters.js'; import { auth } from '../lib/stores/auth.js';
  let petList=$state([]); pets.subscribe(v=>petList=v); let filters=$state({species:''}); petFilters.subscribe(v=>filters=v); let loading=$state(true); let error=$state('');
  async function load(){loading=true;try{const data=await api(`/pets${filters.species?`?species=${filters.species}`:''}`); pets.set(Array.isArray(data)?data:data.data||[]);}catch(e){error=e.message}finally{loading=false}}
  async function adopt(pet){try{await api(`/pets/${pet.id}/adopt`,{method:'POST',body:'{}'});await load();}catch(e){error=e.message}}
  load();
</script>
<Navbar/><main class="mx-auto max-w-6xl px-4 py-8"><div class="mb-6 flex flex-wrap items-end justify-between gap-3"><div><h1 class="text-3xl font-black text-amber-900">Pets disponíveis</h1><p class="text-stone-600">Encontre um novo lar.</p></div>{#if $auth.user?.role?.name === 'CADASTRADO'}<a href="#/registrar-pet" class="rounded-xl bg-amber-700 px-4 py-2 font-bold text-white">Registrar pet</a>{/if}</div>
<div class="mb-6 flex gap-2">{#each [['','Todos'],['CAO','Cães'],['GATO','Gatos']] as [value,label]}<button onclick={()=>{petFilters.set({species:value});load();}} class="rounded-full border px-4 py-2">{label}</button>{/each}</div>
{#if loading}<p>Carregando...</p>{:else if error}<p class="text-red-600">{error}</p>{:else if !petList.length}<p>Nenhum pet encontrado.</p>{:else}<div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">{#each petList as pet}<PetCard {pet} onAdopt={adopt} canAdopt={$auth.user?.role?.name === 'CADASTRADO'} currentUserId={$auth.user?.id}/>{/each}</div>{/if}</main>
