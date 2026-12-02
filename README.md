# EntreLares

Aplicação de lares temporários e adoção de cães e gatos, com loja pet e API REST JSON. Frontend Svelte + Vite e backend Laravel + Sanctum são aplicações desacopladas; o MySQL e o phpMyAdmin são iniciados pelo Docker Compose.

## Requisitos

- Docker Desktop com Docker Compose v2 para banco e backend em containers.
- Node.js 20.19+ ou 22.12+ e npm para executar o frontend localmente (Vite 8).
- PHP 8.3+ e Composer 2 para executar testes do backend fora do Docker.

## Subir com Docker

Na raiz do repositório:

```bash
docker compose up --build -d
docker compose exec backend php artisan migrate --seed
```

O backend instala as dependências do Composer ao iniciar. O frontend é executado localmente em outro terminal:

```bash
cd frontend
copy .env.example .env
npm ci
npm run dev -- --host 0.0.0.0
```

No PowerShell, `copy` funciona como `Copy-Item`; em Bash, use `cp .env.example .env`. A aplicação fica em <http://localhost:5173>, a API em <http://localhost:8000/api> e o phpMyAdmin em <http://localhost:8081> (servidor `mysql`, usuário `entrelares`, senha `entrelares`). O MySQL usa a porta `3306` e mantém os dados no volume `mysql_data`.

Para encerrar sem apagar os dados: `docker compose down`. Para reconstruir o schema e os dados de demonstração deliberadamente, rode `docker compose exec backend php artisan migrate:fresh --seed` (isso apaga os dados existentes).

## Configuração de ambiente

- `backend/.env.example`: configuração Laravel, acesso MySQL, `CPF_HMAC_KEY` e `FRONTEND_URL`. O Compose injeta os valores de desenvolvimento definidos em `docker-compose.yml`.
- `frontend/.env.example`: `VITE_API_BASE_URL`, por padrão `http://localhost:8000/api`; copie para `frontend/.env` antes de iniciar o Vite.
- Fora do Compose, copie `backend/.env.example` para `backend/.env`, defina uma `APP_KEY` com `php artisan key:generate`, configure `DB_HOST=127.0.0.1` e ajuste as credenciais do MySQL.
- Os valores presentes no Compose e nos exemplos são apenas para desenvolvimento. Em produção, use segredos próprios para `APP_KEY` e `CPF_HMAC_KEY`, desative `APP_DEBUG` e configure as origens CORS explicitamente.

## Usuários de demonstração

Todos os usuários seed usam a senha `password`. É possível entrar com o e-mail ou CPF cadastrado.

| Papel | E-mail | Pontos iniciais |
| --- | --- | ---: |
| CADASTRADO | `cadastrado@entrelares.test` | 300 |
| VENDEDOR | `vendedor@entrelares.test` | 0 |
| VISTORIADOR | `vistoriador@entrelares.test` | 0 |
| ADMINISTRADOR | `admin@entrelares.test` | 0 |

## Rotas da API

Todas as rotas abaixo usam JSON. `POST /api/register` e `POST /api/login` são públicas; todas as demais exigem `Authorization: Bearer <token>`. Sem autenticação a API responde `401`; papel não autorizado responde `403`.

| Método e rota | Papel exigido | Uso |
| --- | --- | --- |
| `POST /api/register` | Público | Cadastro; o papel inicial é CADASTRADO. |
| `POST /api/login` | Público | Login com e-mail ou CPF e senha. |
| `GET /api/me`, `POST /api/logout` | Qualquer autenticado | Sessão/token atual. |
| `GET /` | Qualquer autenticado | Status JSON da API; convidados recebem `401` JSON. |
| `GET /api/users/{user}`, `PUT /api/users/{user}` | Qualquer autenticado; propriedade validada pela policy | Consultar/editar perfil próprio. |
| `GET /api/pets` | Qualquer autenticado | Listagem e filtro por espécie. |
| `POST /api/pets`, `POST /api/pets/{pet}/adopt` | CADASTRADO | Registrar e adotar pet. |
| `PUT /api/pets/{pet}`, `DELETE /api/pets/{pet}` | ADMINISTRADOR | Administrar pets. |
| `GET /api/product-categories`, `GET /api/products`, `GET /api/products/{product}` | Qualquer autenticado | Categorias, busca e detalhe de produto. |
| `GET /api/seller/products`, `POST /api/products`, `PUT /api/products/{product}`, `DELETE /api/products/{product}` | VENDEDOR; propriedade validada pela policy | CRUD dos próprios produtos. |
| `GET /api/cart`, `POST /api/cart/products/{product}`, `PUT /api/cart/items/{item}`, `DELETE /api/cart/items/{item}` | CADASTRADO | Consultar e editar carrinho. |
| `POST /api/checkout`, `GET /api/orders/mine` | CADASTRADO | Finalizar compra e consultar pedidos próprios. |
| `GET /api/seller/orders`, `PUT /api/seller/order-items/{item}/decide` | VENDEDOR | Consultar pedidos dos próprios produtos e decidir itens. |
| `GET /api/coupons`, `POST /api/coupons/{coupon}/exchange` | CADASTRADO | Consultar/trocar cupons com pontos. |
| `GET /api/inspector/users` | VISTORIADOR | Consultar contas para vistoria. |
| `POST /api/reports`, `GET /api/inspector/reports` | VISTORIADOR | Criar e consultar relatórios próprios. |
| `GET /api/reports`, `PUT /api/reports/{report}/resolve` | ADMINISTRADOR | Consultar e resolver relatórios. |
| `GET /api/admin/users`, `POST /api/admin/users`, `PUT /api/admin/users/{user}` | ADMINISTRADOR | Gerenciar contas VENDEDOR/VISTORIADOR; CPF/senha não são retornados. |
| `GET /api/admin/products`, `PUT /api/admin/products/{product}` | ADMINISTRADOR | Listar e editar produtos de qualquer vendedor. |
| `DELETE /api/users/{user}` | ADMINISTRADOR | Excluir conta. |
| `DELETE /api/products/{product}` | VENDEDOR proprietário ou ADMINISTRADOR (policy) | Remover produto. |

## Testes e build

Testes do backend (SQLite em memória, sem depender de um MySQL ativo):

```bash
cd backend
composer install
composer test
```

Build de produção do frontend:

```bash
cd frontend
npm ci
npm run build
```

## Pastas

- `backend/`: API Laravel, migrations, seeders e testes.
- `frontend/`: SPA Svelte + Vite, cliente HTTP e interface.
- `docker-compose.yml`: MySQL, phpMyAdmin e API.
