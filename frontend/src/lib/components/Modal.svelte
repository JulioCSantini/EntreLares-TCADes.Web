<script>
  let { open = false, title = '', onclose, children } = $props();
</script>

{#if open}
  <div class="fixed inset-0 z-50 grid place-items-center bg-black/40 p-4" role="dialog" aria-modal="true">
    <section class="w-full max-w-lg rounded-2xl bg-white p-5 shadow-xl">
      <div class="mb-4 flex items-center justify-between"><h2 class="text-lg font-bold">{title}</h2><button onclick={onclose} aria-label="Fechar">✕</button></div>
      {@render children?.()}
    </section>
  </div>
{/if}
