<script>
  let { label, name, type = 'text', value = $bindable(''), placeholder = '', required = false, error = '' } = $props();
</script>

<label class="grid gap-1 text-sm font-semibold text-stone-700" for={name}>
  {label}
  <input id={name} {name} {type} bind:value {placeholder} {required} class="rounded-xl border border-stone-300 bg-white px-3 py-2 font-normal outline-none focus:border-amber-700" />
  {#if error}<span class="text-xs font-normal text-red-600">{error}</span>{/if}
</label>
