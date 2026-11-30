<script>
  import { api } from '../lib/services/api.js';
  import { setSession } from '../lib/stores/auth.js';
  let form = $state({ name:'', address:'', cpf:'', email:'', phone:'', password:'', password_confirmation:'' }); let errors = $state({}); let loading = $state(false);
  async function submit() { loading=true; try { const data=await api('/register',{method:'POST',body:JSON.stringify(form)}); setSession(data.token,data.user); window.location.hash='/pets'; } catch(e){errors=e.errors||{}} finally{loading=false} }
</script>

<main class="mx-auto max-w-xl px-4 py-10"><form onsubmit={(e)=>{e.preventDefault();submit();}} class="grid gap-3 rounded-3xl border bg-white p-6 shadow-sm">
<h1 class="text-2xl font-black text-amber-800">Criar conta</h1>
{#each [['name','Nome'],['address','Endereço'],['cpf','CPF'],['email','E-mail'],['phone','Telefone']] as [key,label]}<label class="grid gap-1 text-sm font-bold">{label}<input bind:value={form[key]} required class="rounded-xl border px-3 py-2 font-normal" />{#if errors[key]}<span class="text-xs text-red-600">{errors[key][0]}</span>{/if}</label>{/each}
<label class="grid gap-1 text-sm font-bold">Senha<input bind:value={form.password} type="password" required class="rounded-xl border px-3 py-2 font-normal" /></label>
<label class="grid gap-1 text-sm font-bold">Confirmar senha<input bind:value={form.password_confirmation} type="password" required class="rounded-xl border px-3 py-2 font-normal" /></label>
<button disabled={loading} class="rounded-xl bg-amber-700 py-3 font-bold text-white">Cadastrar</button></form></main>
