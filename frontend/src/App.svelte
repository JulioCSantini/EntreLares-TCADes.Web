<script>
  import { onMount } from 'svelte'
  import Home from './routes/Home.svelte'
  import Login from './routes/Login.svelte'
  import Cadastro from './routes/Cadastro.svelte'
  import Pets from './routes/Pets.svelte'
  import RegistrarPet from './routes/RegistrarPet.svelte'
  import Loja from './routes/Loja.svelte'
  import Produto from './routes/Produto.svelte'
  import Carrinho from './routes/Carrinho.svelte'
  import TrocarPontos from './routes/TrocarPontos.svelte'
  import Pedidos from './routes/Pedidos.svelte'
  import Perfil from './routes/Perfil.svelte'
  import Painel from './routes/Painel.svelte'
  import CartDrawer from './lib/components/CartDrawer.svelte'
  import { auth } from './lib/stores/auth.js'

  let route = $state(window.location.hash.slice(1) || '/')
  let authState = $state({ token: null, user: null })
  auth.subscribe((value) => authState = value)

  const publicRoutes = ['/login', '/cadastro']
  const roleRoutes = {
    '/painel-vendedor': ['VENDEDOR'],
    '/painel-vistoriador': ['VISTORIADOR'],
    '/painel-admin': ['ADMINISTRADOR'],
    '/registrar-pet': ['CADASTRADO'],
    '/carrinho': ['CADASTRADO'],
    '/trocar-pontos': ['CADASTRADO'],
    '/pedidos': ['CADASTRADO'],
  }

  function updateRoute() {
    route = window.location.hash.slice(1) || '/'
    if (!publicRoutes.includes(route) && route !== '/' && !authState.token) {
      window.location.hash = '/login'
      return
    }
    const allowed = roleRoutes[route]
    if (allowed && !allowed.includes(authState.user?.role?.name)) window.location.hash = '/pets'
  }

  onMount(() => {
    window.addEventListener('hashchange', updateRoute)
    updateRoute()
    return () => window.removeEventListener('hashchange', updateRoute)
  })
</script>

{#if route === '/'}
  <Home />
{:else if route === '/login'}
  <Login />
{:else if route === '/cadastro'}
  <Cadastro />
{:else if route === '/pets'}
  <Pets />
{:else if route === '/registrar-pet'}
  <RegistrarPet />
{:else if route === '/loja'}
  <Loja />
{:else if route.startsWith('/produto/')}
  <Produto id={route.split('/')[2]} />
{:else if route === '/carrinho'}
  <Carrinho />
{:else if route === '/trocar-pontos'}
  <TrocarPontos />
{:else if route === '/pedidos'}
  <Pedidos />
{:else if route === '/perfil'}
  <Perfil />
{:else if route === '/painel-vendedor' || route === '/painel-vistoriador' || route === '/painel-admin'}
  <Painel />
{:else}
  <Home />
{/if}
<CartDrawer />
