<script>
  import Navbar from '../lib/components/Navbar.svelte';
  import { auth } from '../lib/stores/auth.js';
  import { api } from '../lib/services/api.js';

  let state = $state({ user: null });
  auth.subscribe((value) => state = value);
  let role = $derived(state.user?.role?.name || '');
  let orderItems = $state([]);
  let products = $state([]);
  let categories = $state([]);
  let reports = $state([]);
  let pets = $state([]);
  let productsForReports = $state([]);
  let usersForReports = $state([]);
  let error = $state('');
  let fieldErrors = $state({});
  let success = $state('');
  let saving = $state(false);
  let reportSaving = $state(false);
  let reportSuccess = $state('');
  let reportFieldErrors = $state({});
  let reportForm = $state({ type: 'PET', target_id: '', content: '', error_description: '' });
  let form = $state({
    category_id: '',
    name: '',
    description: '',
    price: '',
    stock: 0,
    image_url: 'https://picsum.photos/seed/entrelares-product-new/400/400',
  });
  let reportTargets = $derived(reportForm.type === 'PET' ? pets : reportForm.type === 'PRODUTO' ? productsForReports : usersForReports);

  async function load() {
    try {
      if (role === 'VENDEDOR') {
        const [orderData, productData, categoryData] = await Promise.all([
          api('/seller/orders'),
          api('/seller/products'),
          api('/product-categories'),
        ]);
        orderItems = orderData.items || [];
        products = productData.products || [];
        categories = categoryData.categories || [];
        if (!form.category_id && categories.length) form.category_id = String(categories[0].id);
      } else if (role === 'VISTORIADOR') {
        const [reportData, petData, productData, userData] = await Promise.all([
          api('/inspector/reports'),
          api('/pets'),
          api('/products'),
          api('/inspector/users'),
        ]);
        reports = reportData.reports || [];
        pets = Array.isArray(petData) ? petData : petData.data || [];
        productsForReports = Array.isArray(productData) ? productData : productData.data || [];
        usersForReports = userData.users || [];
      } else if (role === 'ADMINISTRADOR') {
        const data = await api('/reports');
        reports = data.reports || [];
      }
    } catch (requestError) {
      error = requestError.message;
    }
  }

  async function createProduct(event) {
    event.preventDefault();
    saving = true;
    error = '';
    success = '';
    fieldErrors = {};

    try {
      await api('/products', {
        method: 'POST',
        body: JSON.stringify({ ...form, category_id: Number(form.category_id), price: Number(form.price), stock: Number(form.stock) }),
      });
      success = 'Produto criado.';
      form.name = '';
      form.description = '';
      form.price = '';
      form.stock = 0;
      await load();
    } catch (requestError) {
      error = requestError.message;
      fieldErrors = requestError.errors || {};
    } finally {
      saving = false;
    }
  }

  async function createReport(event) {
    event.preventDefault();
    reportSaving = true;
    reportSuccess = '';
    reportFieldErrors = {};
    error = '';

    try {
      await api('/reports', {
        method: 'POST',
        body: JSON.stringify({ ...reportForm, target_id: Number(reportForm.target_id) }),
      });
      reportSuccess = 'Relatório enviado ao administrador.';
      reportForm.target_id = '';
      reportForm.content = '';
      reportForm.error_description = '';
      await load();
    } catch (requestError) {
      error = requestError.message;
      reportFieldErrors = requestError.errors || {};
    } finally {
      reportSaving = false;
    }
  }

  load();
</script>

<Navbar />
<main class="mx-auto max-w-5xl px-4 py-10">
  <h1 class="mb-5 text-3xl font-black text-amber-900">Painel {role}</h1>

  {#if error}<p class="mb-4 rounded-xl bg-red-50 p-3 text-red-700">{error}</p>{/if}

  {#if role === 'VENDEDOR'}
    <section class="mb-10 rounded-2xl border border-stone-200 bg-white p-5">
      <h2 class="mb-4 text-xl font-bold">Cadastrar produto</h2>
      {#if success}<p class="mb-3 text-green-700">{success}</p>{/if}
      <form onsubmit={createProduct} class="grid gap-3 md:grid-cols-2">
        <label class="grid gap-1 text-sm font-semibold">Categoria
          <select bind:value={form.category_id} required class="rounded-xl border border-stone-300 px-3 py-2">
            {#each categories as category}<option value={category.id}>{category.name}</option>{/each}
          </select>
          {#if fieldErrors.category_id}<span class="text-xs text-red-600">{fieldErrors.category_id[0]}</span>{/if}
        </label>
        <label class="grid gap-1 text-sm font-semibold">Nome
          <input bind:value={form.name} required maxlength="255" class="rounded-xl border border-stone-300 px-3 py-2" />
          {#if fieldErrors.name}<span class="text-xs text-red-600">{fieldErrors.name[0]}</span>{/if}
        </label>
        <label class="grid gap-1 text-sm font-semibold md:col-span-2">Descrição
          <textarea bind:value={form.description} required rows="3" class="rounded-xl border border-stone-300 px-3 py-2"></textarea>
          {#if fieldErrors.description}<span class="text-xs text-red-600">{fieldErrors.description[0]}</span>{/if}
        </label>
        <label class="grid gap-1 text-sm font-semibold">Preço
          <input bind:value={form.price} type="number" min="0.01" step="0.01" required class="rounded-xl border border-stone-300 px-3 py-2" />
          {#if fieldErrors.price}<span class="text-xs text-red-600">{fieldErrors.price[0]}</span>{/if}
        </label>
        <label class="grid gap-1 text-sm font-semibold">Estoque
          <input bind:value={form.stock} type="number" min="0" step="1" required class="rounded-xl border border-stone-300 px-3 py-2" />
          {#if fieldErrors.stock}<span class="text-xs text-red-600">{fieldErrors.stock[0]}</span>{/if}
        </label>
        <label class="grid gap-1 text-sm font-semibold md:col-span-2">URL da imagem
          <input bind:value={form.image_url} type="url" required class="rounded-xl border border-stone-300 px-3 py-2" />
          {#if fieldErrors.image_url}<span class="text-xs text-red-600">{fieldErrors.image_url[0]}</span>{/if}
        </label>
        <button disabled={saving || !categories.length} class="rounded-xl bg-amber-700 px-5 py-3 font-bold text-white disabled:opacity-50">
          {saving ? 'Salvando...' : 'Criar produto'}
        </button>
      </form>
    </section>

    <section class="mb-10">
      <h2 class="mb-4 text-xl font-bold">Meus produtos</h2>
      {#if products.length}
        <div class="grid gap-3 sm:grid-cols-2">
          {#each products as product}
            <article class="flex gap-4 rounded-2xl border border-stone-200 bg-white p-4">
              <img src={product.image_url} alt={product.name} class="h-20 w-20 rounded-xl object-cover" />
              <div><h3 class="font-bold">{product.name}</h3><p class="text-sm text-stone-600">Estoque: {product.stock}</p><p class="text-sm font-semibold">R$ {Number(product.price).toFixed(2)}</p></div>
            </article>
          {/each}
        </div>
      {:else}
        <p class="text-stone-600">Você ainda não cadastrou produtos.</p>
      {/if}
    </section>

    <section>
      <h2 class="mb-4 text-xl font-bold">Pedidos dos meus produtos</h2>
      {#each orderItems as item}
        <article class="mb-3 rounded-2xl border border-stone-200 bg-white p-4">
          <strong>{item.product?.name || `Item ${item.id}`}</strong>
          <p class="text-sm text-stone-600">Quantidade: {item.quantity} · Status: {item.status}</p>
        </article>
      {:else}
        <p class="text-stone-600">Nenhum pedido disponível.</p>
      {/each}
    </section>
  {:else if role === 'VISTORIADOR'}
    <section class="mb-10 rounded-2xl border border-stone-200 bg-white p-5">
      <h2 class="mb-4 text-xl font-bold">Gerar relatório</h2>
      {#if reportSuccess}<p class="mb-3 text-green-700">{reportSuccess}</p>{/if}
      <form onsubmit={createReport} class="grid gap-3 md:grid-cols-2">
        <label class="grid gap-1 text-sm font-semibold">Tipo de item
          <select bind:value={reportForm.type} onchange={() => reportForm.target_id = ''} class="rounded-xl border border-stone-300 px-3 py-2">
            <option value="PET">Pet</option><option value="PRODUTO">Produto</option><option value="CONTA">Conta</option>
          </select>
        </label>
        <label class="grid gap-1 text-sm font-semibold">Item
          <select bind:value={reportForm.target_id} required class="rounded-xl border border-stone-300 px-3 py-2">
            <option value="" disabled>Selecione um item</option>
            {#each reportTargets as target}
              <option value={target.id}>{target.name || target.email} (#{target.id})</option>
            {/each}
          </select>
          {#if reportFieldErrors.target_id}<span class="text-xs text-red-600">{reportFieldErrors.target_id[0]}</span>{/if}
        </label>
        <label class="grid gap-1 text-sm font-semibold md:col-span-2">Relato
          <textarea bind:value={reportForm.content} required rows="3" class="rounded-xl border border-stone-300 px-3 py-2"></textarea>
          {#if reportFieldErrors.content}<span class="text-xs text-red-600">{reportFieldErrors.content[0]}</span>{/if}
        </label>
        <label class="grid gap-1 text-sm font-semibold md:col-span-2">Descrição do erro (opcional)
          <textarea bind:value={reportForm.error_description} rows="2" class="rounded-xl border border-stone-300 px-3 py-2"></textarea>
        </label>
        <button disabled={reportSaving || !reportTargets.length} class="rounded-xl bg-amber-700 px-5 py-3 font-bold text-white disabled:opacity-50">
          {reportSaving ? 'Enviando...' : 'Enviar relatório'}
        </button>
      </form>
    </section>

    <section>
      <h2 class="mb-4 text-xl font-bold">Meus relatórios</h2>
      {#each reports as report}
        <article class="mb-3 rounded-2xl border border-stone-200 bg-white p-4">
          <div class="flex justify-between gap-3"><strong>{report.type} #{report.target_id}</strong><span>{report.status}</span></div>
          <p class="mt-2">{report.content}</p>
          {#if report.error_description}<p class="mt-1 text-sm text-stone-600">{report.error_description}</p>{/if}
        </article>
      {:else}
        <p class="text-stone-600">Nenhum relatório enviado.</p>
      {/each}
    </section>
  {:else}
    {#each reports as report}
      <article class="mb-3 rounded-2xl border border-stone-200 bg-white p-4">{report.status} · {report.content}</article>
    {:else}
      <p class="text-stone-600">Nenhum relatório disponível.</p>
    {/each}
  {/if}
</main>
