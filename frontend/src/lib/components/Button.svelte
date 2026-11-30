<script>
  let { type = 'button', variant = 'primary', disabled = false, onclick, children } = $props();
</script>

<button {type} {disabled} {onclick} class="rounded-xl px-4 py-2 font-semibold transition disabled:cursor-not-allowed disabled:opacity-50 {variant === 'outline' ? 'border border-stone-300 bg-white text-stone-800 hover:bg-stone-50' : variant === 'danger' ? 'bg-red-600 text-white hover:bg-red-700' : 'bg-amber-700 text-white hover:bg-amber-800'}">
  {@render children?.()}
</button>
