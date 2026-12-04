<script>
  import { onMount } from 'svelte';
  import { assetUrl } from '../services/api.js';
  let { pet, onAdopt, canAdopt = false, currentUserId } = $props();
  const placeholderPath = '/images/pet-placeholder.svg';
  const placeholderUrl = assetUrl(placeholderPath);
  let imageSrc = $state(placeholderUrl);
  let imageApiRequested = false;

  async function loadImageFromApi() {
    if (imageApiRequested) return;
    imageApiRequested = true;

    try {
      const endpoint = pet.species === 'GATO'
        ? 'https://api.thecatapi.com/v1/images/search'
        : 'https://dog.ceo/api/breeds/image/random';
      const response = await fetch(endpoint);
      if (!response.ok) throw new Error(`Image API responded with ${response.status}`);

      const data = await response.json();
      const imageUrl = pet.species === 'GATO' ? data[0]?.url : data.message;
      if (typeof imageUrl !== 'string' || !imageUrl) {
        throw new Error('Image API did not return an image URL');
      }

      imageSrc = imageUrl;
    } catch (error) {
      console.error(`Não foi possível carregar a imagem de ${pet.name}.`, error);
      imageSrc = placeholderUrl;
    }
  }

  function handleImageError() {
    if (imageSrc === placeholderUrl) return;
    if (!imageApiRequested) {
      loadImageFromApi();
      return;
    }
    imageSrc = placeholderUrl;
  }

  onMount(() => {
    imageSrc = assetUrl(pet.photo_url || placeholderPath);
    if (!pet.photo_url || pet.photo_url.endsWith(placeholderPath)) {
      loadImageFromApi();
    }
  });
</script>

<article class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm">
  <img src={imageSrc} onerror={handleImageError} alt={pet.name} class="h-48 w-full object-cover" />
  <div class="grid gap-2 p-4">
    <div class="flex items-center justify-between"><h2 class="text-lg font-bold">{pet.name}</h2><span class="text-xs font-bold text-amber-700">{pet.status}</span></div>
    <p class="text-sm text-stone-600">{pet.breed} · {pet.location}</p>
    {#if canAdopt && pet.status === 'DISPONIVEL' && pet.registered_by !== currentUserId}
      <button onclick={() => onAdopt?.(pet)} class="rounded-xl bg-amber-700 px-3 py-2 font-bold text-white">Adotar</button>
    {/if}
  </div>
</article>
