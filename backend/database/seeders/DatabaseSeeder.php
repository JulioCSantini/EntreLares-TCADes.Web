<?php

namespace Database\Seeders;

use App\Models\Coupon;
use App\Models\Pet;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Role;
use App\Models\User;
use App\Services\PetImageService;
use App\Support\CpfHasher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $roles = collect([
            ['name' => 'CADASTRADO', 'privilege_level' => 1],
            ['name' => 'VENDEDOR', 'privilege_level' => 2],
            ['name' => 'VISTORIADOR', 'privilege_level' => 3],
            ['name' => 'ADMINISTRADOR', 'privilege_level' => 4],
        ])->mapWithKeys(fn (array $role) => [
            $role['name'] => Role::query()->firstOrCreate(
                ['name' => $role['name']],
                ['privilege_level' => $role['privilege_level']],
            ),
        ]);

        $users = [
            'CADASTRADO' => ['nome' => 'Ana Cadastrada', 'email' => 'cadastrado@entrelares.test', 'cpf' => '52998224725', 'pontos' => 300],
            'VENDEDOR' => ['nome' => 'Vítor Vendedor', 'email' => 'vendedor@entrelares.test', 'cpf' => '11144477735', 'pontos' => 0],
            'VISTORIADOR' => ['nome' => 'Vera Vistoriadora', 'email' => 'vistoriador@entrelares.test', 'cpf' => '93541134780', 'pontos' => 0],
            'ADMINISTRADOR' => ['nome' => 'Alice Administradora', 'email' => 'admin@entrelares.test', 'cpf' => '12345678909', 'pontos' => 0],
        ];

        foreach ($users as $roleName => $data) {
            User::query()->updateOrCreate(
                ['email' => $data['email']],
                [
                    'role_id' => $roles[$roleName]->id,
                    'name' => $data['nome'],
                    'address' => 'Rua das Flores, 100',
                    'cpf_hash' => CpfHasher::hash($data['cpf']),
                    'phone' => '(11) 99999-0000',
                    'password' => Hash::make('password'),
                    'points' => $data['pontos'],
                ],
            );
        }

        $categories = collect([
            'racao' => 'Ração',
            'acessorios' => 'Acessórios',
            'remedios' => 'Remédios',
            'brinquedos' => 'Brinquedos',
            'higiene' => 'Higiene',
        ])->mapWithKeys(fn (string $name, string $slug) => [
            $slug => ProductCategory::query()->updateOrCreate(['slug' => $slug], ['name' => $name]),
        ]);

        $seller = User::query()->where('email', 'vendedor@entrelares.test')->firstOrFail();

        $productRows = [
            ['racao', 'Ração Premium Cães', 'Alimento completo para cães adultos.', 129.90, 20],
            ['racao', 'Ração Natural Gatos', 'Nutrição balanceada para gatos adultos.', 119.90, 15],
            ['acessorios', 'Coleira Ajustável', 'Coleira resistente com regulagem.', 49.90, 30],
            ['remedios', 'Antipulgas', 'Proteção contra pulgas e carrapatos.', 89.90, 12],
            ['brinquedos', 'Bola Mordedora', 'Brinquedo resistente para interação.', 29.90, 25],
            ['higiene', 'Shampoo Neutro', 'Limpeza suave para cães e gatos.', 39.90, 18],
        ];

        foreach ($productRows as $index => [$categorySlug, $name, $description, $price, $stock]) {
            $id = $index + 1;
            Product::query()->updateOrCreate(
                ['seller_id' => $seller->id, 'name' => $name],
                [
                    'category_id' => $categories[$categorySlug]->id,
                    'description' => $description,
                    'price' => $price,
                    'stock' => $stock,
                    'image_url' => "https://picsum.photos/seed/entrelares-product-{$id}/400/400",
                ],
            );
        }

        $demoUser = User::query()->where('email', 'cadastrado@entrelares.test')->firstOrFail();
        $registeredBy = User::query()->where('email', 'admin@entrelares.test')->firstOrFail();
        $petImages = app(PetImageService::class);

        $pets = [
            ['Luna', 'Vira-lata', 'CAO', 'São Paulo, SP', 'https://picsum.photos/seed/entrelares-luna/600/400'],
            ['Mingau', 'SRD', 'GATO', 'Campinas, SP', 'https://picsum.photos/seed/entrelares-mingau/600/400'],
            ['Thor', 'Golden Retriever', 'CAO', 'Belo Horizonte, MG', 'https://picsum.photos/seed/entrelares-thor/600/400'],
        ];

        foreach ($pets as [$name, $breed, $species, $location, $legacyPhotoUrl]) {
            $photoUrl = $petImages->resolve(null, $species);

            Pet::query()
                ->where('registered_by', $demoUser->id)
                ->where('name', $name)
                ->where('photo_url', $legacyPhotoUrl)
                ->update(['registered_by' => $registeredBy->id]);

            Pet::query()->updateOrCreate(
                ['registered_by' => $registeredBy->id, 'name' => $name],
                [
                    'breed' => $breed,
                    'species' => $species,
                    'location' => $location,
                    'photo_url' => $photoUrl,
                    'status' => 'DISPONIVEL',
                ],
            );
        }

        foreach ([
            ['DESCONTO20', 20, 100],
            ['DESCONTO30', 30, 200],
            ['DESCONTO40', 40, 300],
        ] as [$code, $discount, $cost]) {
            Coupon::query()->updateOrCreate(
                ['code' => $code],
                ['discount_percent' => $discount, 'points_cost' => $cost, 'valid_until' => null],
            );
        }
    }
}
