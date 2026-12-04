<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Pet;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Role;
use App\Models\User;
use App\Support\CpfHasher;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BusinessModulesTest extends TestCase
{
    use RefreshDatabase;

    private Role $cadastrado;
    private Role $vendedor;
    private Role $vistoriador;
    private Role $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cadastrado = Role::create(['name' => 'CADASTRADO', 'privilege_level' => 1]);
        $this->vendedor = Role::create(['name' => 'VENDEDOR', 'privilege_level' => 2]);
        $this->vistoriador = Role::create(['name' => 'VISTORIADOR', 'privilege_level' => 3]);
        $this->admin = Role::create(['name' => 'ADMINISTRADOR', 'privilege_level' => 4]);
    }

    public function test_register_pet_credits_50_points(): void
    {
        Http::fake(['https://dog.ceo/*' => Http::response(['message' => 'https://example.test/dog.jpg', 'status' => 'success'])]);
        $user = $this->user($this->cadastrado, 'pet-owner@example.com');
        Sanctum::actingAs($user);

        $this->postJson('/api/pets', [
            'name' => 'Luna', 'breed' => 'SRD', 'species' => 'CAO', 'location' => 'SP',
        ])->assertCreated()
            ->assertJsonPath('pet.status', 'DISPONIVEL')
            ->assertJsonPath('pet.photo_url', 'https://example.test/dog.jpg');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'points' => 50]);
        $this->assertDatabaseHas('point_transactions', ['user_id' => $user->id, 'pet_id' => 1, 'points' => 50]);
    }

    public function test_adoption_requires_not_registered_and_credits_100_points(): void
    {
        $owner = $this->user($this->cadastrado, 'owner@example.com');
        $adopter = $this->user($this->cadastrado, 'adopter@example.com');
        $pet = Pet::create(['registered_by' => $owner->id, 'name' => 'Thor', 'breed' => 'SRD', 'species' => 'CAO', 'location' => 'SP', 'photo_url' => '/images/pet-placeholder.svg', 'status' => 'DISPONIVEL']);

        Sanctum::actingAs($owner);
        $this->postJson("/api/pets/{$pet->id}/adopt")->assertForbidden();

        Sanctum::actingAs($adopter);
        $this->postJson("/api/pets/{$pet->id}/adopt")
            ->assertOk()->assertJsonPath('pet.status', 'ADOTADO');

        $this->assertDatabaseHas('users', ['id' => $adopter->id, 'points' => 100]);
        $this->assertDatabaseHas('point_transactions', ['user_id' => $adopter->id, 'points' => 100]);
    }

    public function test_demo_user_can_adopt_seeded_pets(): void
    {
        $this->seed(DatabaseSeeder::class);
        $demoUser = User::query()->where('email', 'cadastrado@entrelares.test')->firstOrFail();
        $pet = Pet::query()->where('name', 'Luna')->firstOrFail();

        $this->assertNotSame($demoUser->id, $pet->registered_by);

        Sanctum::actingAs($demoUser);
        $this->postJson("/api/pets/{$pet->id}/adopt")
            ->assertOk()
            ->assertJsonPath('pet.status', 'ADOTADO');
    }

    public function test_exchange_requires_sufficient_points(): void
    {
        $user = $this->user($this->cadastrado, 'points@example.com', 50);
        $coupon = Coupon::create(['code' => 'DESCONTO20', 'discount_percent' => 20, 'points_cost' => 100]);
        Sanctum::actingAs($user);

        $this->postJson("/api/coupons/{$coupon->id}/exchange")
            ->assertUnprocessable()->assertJsonValidationErrors(['points']);
    }

    public function test_each_coupon_can_be_exchanged_repeatedly_when_balance_is_enough(): void
    {
        $user = $this->user($this->cadastrado, 'repeat@example.com', 500);
        $coupon = Coupon::create(['code' => 'DESCONTO20', 'discount_percent' => 20, 'points_cost' => 100]);
        Sanctum::actingAs($user);

        $this->postJson("/api/coupons/{$coupon->id}/exchange")->assertCreated();
        $this->assertDatabaseHas('users', ['id' => $user->id, 'points' => 400]);

        $this->postJson("/api/coupons/{$coupon->id}/exchange")->assertCreated();

        $this->assertDatabaseHas('users', ['id' => $user->id, 'points' => 300]);
        $this->assertDatabaseCount('user_coupons', 2);
    }

    public function test_coupon_cannot_be_reused_at_checkout(): void
    {
        $user = $this->user($this->cadastrado, 'checkout@example.com', 500);
        $seller = $this->user($this->vendedor, 'seller@example.com');
        $category = ProductCategory::create(['name' => 'Ração', 'slug' => 'racao']);
        $product = Product::create(['seller_id' => $seller->id, 'category_id' => $category->id, 'name' => 'Ração', 'description' => 'Teste', 'price' => 100, 'stock' => 10, 'image_url' => 'https://picsum.photos/seed/test/400/400']);
        $coupon = Coupon::create(['code' => 'DESCONTO20', 'discount_percent' => 20, 'points_cost' => 100]);
        $unit = $user->userCoupons()->create(['coupon_id' => $coupon->id]);

        Sanctum::actingAs($user);
        $this->postJson("/api/cart/products/{$product->id}", ['quantity' => 1])->assertCreated();
        $this->postJson('/api/checkout', ['user_coupon_id' => $unit->id])->assertCreated();

        $this->postJson("/api/cart/products/{$product->id}", ['quantity' => 1])->assertCreated();
        $this->postJson('/api/checkout', ['user_coupon_id' => $unit->id])
            ->assertUnprocessable()->assertJsonValidationErrors(['coupon']);
    }

    public function test_cart_accepts_multiple_units_up_to_available_stock(): void
    {
        $user = $this->user($this->cadastrado, 'cart-quantity@example.com');
        $seller = $this->user($this->vendedor, 'cart-quantity-seller@example.com');
        $category = ProductCategory::create(['name' => 'Acessórios', 'slug' => 'acessorios']);
        $product = Product::create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'name' => 'Coleira',
            'description' => 'Teste',
            'price' => 25,
            'stock' => 5,
            'image_url' => 'https://picsum.photos/seed/coleira/400/400',
        ]);
        Sanctum::actingAs($user);

        $this->postJson("/api/cart/products/{$product->id}", ['quantity' => 3])
            ->assertCreated()
            ->assertJsonPath('cart.items.0.quantity', 3);

        $this->postJson("/api/cart/products/{$product->id}", ['quantity' => 2])
            ->assertCreated()
            ->assertJsonPath('cart.items.0.quantity', 5);

        $this->postJson("/api/cart/products/{$product->id}", ['quantity' => 1])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['quantity']);
    }

    public function test_cart_quantity_can_be_reduced_or_removed_without_changing_stock(): void
    {
        $user = $this->user($this->cadastrado, 'cart-remove@example.com');
        $seller = $this->user($this->vendedor, 'cart-remove-seller@example.com');
        $category = ProductCategory::create(['name' => 'Brinquedos', 'slug' => 'brinquedos']);
        $product = Product::create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'name' => 'Bola',
            'description' => 'Teste',
            'price' => 15,
            'stock' => 4,
            'image_url' => 'https://picsum.photos/seed/bola/400/400',
        ]);
        Sanctum::actingAs($user);

        $cart = $this->postJson("/api/cart/products/{$product->id}", ['quantity' => 4])
            ->assertCreated()
            ->assertJsonPath('cart.items.0.quantity', 4);
        $itemId = $cart->json('cart.items.0.id');

        $this->putJson("/api/cart/items/{$itemId}", ['quantity' => 2])
            ->assertOk()
            ->assertJsonPath('cart.items.0.quantity', 2);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 4]);

        $this->deleteJson("/api/cart/items/{$itemId}")
            ->assertOk()
            ->assertJsonPath('cart.items', []);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 4]);
    }

    public function test_search_and_category_filter_work_without_accents_or_case(): void
    {
        $seller = $this->user($this->vendedor, 'seller-search@example.com');
        $category = ProductCategory::create(['name' => 'Acessórios', 'slug' => 'acessorios']);
        Product::create(['seller_id' => $seller->id, 'category_id' => $category->id, 'name' => 'Coleira Ajustável', 'description' => 'Para cães', 'price' => 50, 'stock' => 5, 'image_url' => 'https://picsum.photos/seed/c/400/400']);
        Sanctum::actingAs($this->user($this->cadastrado, 'search@example.com'));

        $this->getJson('/api/products?search=coleira&category=acessorios')
            ->assertOk()->assertJsonFragment(['name' => 'Coleira Ajustável']);
    }

    public function test_seller_can_create_product_but_registered_user_cannot(): void
    {
        $seller = $this->user($this->vendedor, 'seller-create@example.com');
        $category = ProductCategory::create(['name' => 'Brinquedos', 'slug' => 'brinquedos']);
        $payload = [
            'category_id' => $category->id,
            'name' => 'Brinquedo novo',
            'description' => 'Produto criado pelo vendedor.',
            'price' => 35.50,
            'stock' => 8,
            'image_url' => 'https://picsum.photos/seed/new-product/400/400',
        ];

        Sanctum::actingAs($seller);
        $this->postJson('/api/products', $payload)
            ->assertCreated()
            ->assertJsonPath('product.name', 'Brinquedo novo');

        $this->assertDatabaseHas('products', [
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'name' => 'Brinquedo novo',
        ]);

        Sanctum::actingAs($this->user($this->cadastrado, 'buyer-create@example.com'));
        $this->postJson('/api/products', $payload)->assertForbidden();
    }

    public function test_admin_can_create_and_update_managed_accounts(): void
    {
        Sanctum::actingAs($this->user($this->admin, 'admin-managed@example.com'));

        $created = $this->postJson('/api/admin/users', [
            'name' => 'Vendedora Gerenciada',
            'address' => 'Rua das Flores, 10',
            'cpf' => '52998224725',
            'email' => 'managed-seller@example.com',
            'phone' => '11999990000',
            'role' => 'VENDEDOR',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertCreated()->assertJsonPath('user.role.name', 'VENDEDOR');

        $this->assertArrayNotHasKey('cpf_hash', $created->json('user'));
        $this->assertArrayNotHasKey('password', $created->json('user'));
        $managedUserId = $created->json('user.id');

        $this->putJson("/api/admin/users/{$managedUserId}", [
            'name' => 'Vistoriadora Gerenciada',
            'role' => 'VISTORIADOR',
        ])->assertOk()->assertJsonPath('user.role.name', 'VISTORIADOR');

        $this->assertDatabaseHas('users', [
            'id' => $managedUserId,
            'name' => 'Vistoriadora Gerenciada',
            'role_id' => $this->vistoriador->id,
        ]);
    }

    public function test_admin_can_update_products_and_view_admin_product_list(): void
    {
        $seller = $this->user($this->vendedor, 'admin-product-seller@example.com');
        $category = ProductCategory::create(['name' => 'Acessórios', 'slug' => 'acessorios']);
        $product = Product::create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'name' => 'Coleira',
            'description' => 'Coleira simples.',
            'price' => 20,
            'stock' => 2,
            'image_url' => 'https://picsum.photos/seed/admin-product/400/400',
        ]);
        Sanctum::actingAs($this->user($this->admin, 'admin-product@example.com'));

        $this->getJson('/api/admin/products')
            ->assertOk()
            ->assertJsonFragment(['seller_id' => $seller->id]);

        $this->putJson("/api/admin/products/{$product->id}", ['stock' => 12, 'price' => 25])
            ->assertOk()
            ->assertJsonPath('product.stock', 12)
            ->assertJsonPath('product.price', 25);

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 12, 'price' => 25]);
    }

    public function test_inspector_cannot_report_a_missing_target(): void
    {
        Sanctum::actingAs($this->user($this->vistoriador, 'missing-target-inspector@example.com'));

        $this->postJson('/api/reports', [
            'type' => 'PET',
            'target_id' => 999999,
            'content' => 'Relatório sem alvo',
        ])->assertUnprocessable()->assertJsonValidationErrors(['target_id']);
    }

    public function test_inspector_can_create_and_list_own_reports(): void
    {
        $inspector = $this->user($this->vistoriador, 'inspector-reports@example.com');
        $pet = Pet::create([
            'registered_by' => $this->user($this->cadastrado, 'report-pet-owner@example.com')->id,
            'name' => 'Nina',
            'breed' => 'SRD',
            'species' => 'GATO',
            'location' => 'SP',
            'photo_url' => '/images/pet-placeholder.svg',
            'status' => 'DISPONIVEL',
        ]);
        $category = ProductCategory::create(['name' => 'Higiene', 'slug' => 'higiene']);
        Product::create([
            'seller_id' => $this->user($this->vendedor, 'inspector-report-product-owner@example.com')->id,
            'category_id' => $category->id,
            'name' => 'Shampoo de vistoria',
            'description' => 'Produto para testar seleção de relatórios.',
            'price' => 25,
            'stock' => 4,
            'image_url' => 'https://picsum.photos/seed/inspector-report/400/400',
        ]);

        Sanctum::actingAs($inspector);
        $this->getJson('/api/pets')->assertOk()->assertJsonFragment(['id' => $pet->id, 'name' => 'Nina']);
        $this->getJson('/api/products')->assertOk()->assertJsonFragment(['name' => 'Shampoo de vistoria']);
        $this->getJson('/api/inspector/users')->assertOk()->assertJsonFragment(['email' => 'report-pet-owner@example.com']);

        $this->postJson('/api/reports', [
            'type' => 'PET',
            'target_id' => $pet->id,
            'content' => 'Relatório de vistoria',
            'error_description' => 'Dados de localização incompletos.',
        ])->assertCreated()->assertJsonPath('report.status', 'ABERTA');

        $this->getJson('/api/inspector/reports')
            ->assertOk()
            ->assertJsonFragment(['content' => 'Relatório de vistoria']);

        $registered = $this->user($this->cadastrado, 'report-forbidden@example.com');
        Sanctum::actingAs($registered);
        $this->postJson('/api/reports', [
            'type' => 'PET', 'target_id' => $pet->id, 'content' => 'Sem permissão',
        ])->assertForbidden();
    }

    public function test_seller_can_accept_their_order_item(): void
    {
        $buyer = $this->user($this->cadastrado, 'buyer@example.com');
        $seller = $this->user($this->vendedor, 'seller-orders@example.com');
        $category = ProductCategory::create(['name' => 'Brinquedos', 'slug' => 'brinquedos']);
        $product = Product::create(['seller_id' => $seller->id, 'category_id' => $category->id, 'name' => 'Bola', 'description' => 'Teste', 'price' => 20, 'stock' => 5, 'image_url' => 'https://picsum.photos/seed/b/400/400']);

        Sanctum::actingAs($buyer);
        $this->postJson("/api/cart/products/{$product->id}", ['quantity' => 1])->assertCreated();
        $checkout = $this->postJson('/api/checkout')->assertCreated();
        $itemId = $checkout->json('order.items.0.id');

        Sanctum::actingAs($seller);
        $this->putJson("/api/seller/order-items/{$itemId}/decide", ['status' => 'ACEITO'])
            ->assertOk()->assertJsonPath('item.status', 'ACEITO');
    }

    private function user(Role $role, string $email, int $points = 0): User
    {
        return User::create([
            'role_id' => $role->id,
            'name' => 'Usuário Teste',
            'address' => 'Rua Teste',
            'cpf_hash' => CpfHasher::hash(fake()->numerify('###########') ?: '52998224725'),
            'email' => $email,
            'phone' => '1111',
            'password' => Hash::make('password'),
            'points' => $points,
        ]);
    }
}
