<script>
import { cart, toggleCart } from '../stores/cart.js'
let drawerState = $state({drawerOpen:false, items:[], subtotal:0})
cart.subscribe((value) => drawerState = value)
</script>

{#if drawerState.drawerOpen}
  <button class="fixed inset-0 z-50 h-full w-full bg-black/30" aria-label="Fechar carrinho" onclick={() => toggleCart(false)}></button>
  <aside class="fixed right-0 top-0 z-50 h-full w-full max-w-sm bg-white p-5 shadow-xl">
    <div class="mb-5 flex justify-between"><h2 class="text-xl font-black">Carrinho</h2><button onclick={() => toggleCart(false)}>✕</button></div>
    {#each drawerState.items as item}<p class="border-b py-3">{item.name} × {item.quantity}</p>{:else}<p>Seu carrinho está vazio.</p>{/each}
    <strong class="mt-5 block">Subtotal: R$ {Number(drawerState.subtotal).toFixed(2)}</strong>
    <a href="#/carrinho" onclick={() => toggleCart(false)} class="mt-5 block rounded-xl bg-amber-700 py-3 text-center font-bold text-white">Ver carrinho</a>
  </aside>
{/if}
