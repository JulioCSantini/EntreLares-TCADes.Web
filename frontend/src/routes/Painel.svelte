<script>
import Navbar from '../lib/components/Navbar.svelte';
import { auth } from '../lib/stores/auth.js';
import { api } from '../lib/services/api.js';
let state=$state({user:null});auth.subscribe(v=>state=v);let role=$derived(state.user?.role?.name||'');let items=$state([]),error=$state('');
async function load(){try{if(role==='VENDEDOR'){const data=await api('/seller/orders');items=data.items||[]}else if(role==='VISTORIADOR'||role==='ADMINISTRADOR'){const data=await api('/reports');items=data.reports||[]}}catch(e){error=e.message}}load();
</script>
<Navbar/><main class="mx-auto max-w-5xl px-4 py-10"><h1 class="mb-5 text-3xl font-black text-amber-900">Painel {role}</h1>{#if error}<p class="text-red-600">{error}</p>{/if}{#each items as item}<article class="mb-3 rounded-2xl border bg-white p-4">{item.status||item.id}</article>{:else}<p>Nenhum item disponível.</p>{/each}</main>
