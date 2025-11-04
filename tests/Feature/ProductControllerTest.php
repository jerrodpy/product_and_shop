<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class ProductControllerTest extends TestCase
{
    use RefreshDatabase;
    use WithFaker;

    protected User $user;

    protected Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->createUser();
        $this->company = $this->user->companies()->firstOrFail();
    }

    public function testUserCanCreateProductSuccess(): void
    {
        $data = [
            'name' => $this->faker->word,
            'sku' => $this->faker->unique()->numerify('SKU-####'),
        ];

        $response = $this->actingAsUser($this->user)->postJson('/products', $data);

        $response->assertStatus(Response::HTTP_NO_CONTENT);
        $this->assertDatabaseHas('products', [
            'name' => $data['name'],
            'sku' => $data['sku'],
            'created_by' => $this->user->id,
        ]);
    }

    public function testAdminCanCreateProductSuccess(): void
    {
        $admin = $this->createAdmin();
        $data = [
            'name' => $this->faker->word,
            'sku' => $this->faker->unique()->numerify('SKU-####'),
        ];

        $response = $this->actingAsUser($admin)->postJson('/products', $data);

        $response->assertStatus(Response::HTTP_NO_CONTENT);
        $this->assertDatabaseHas('products', [
            'name' => $data['name'],
            'sku' => $data['sku'],
            'created_by' => $admin->id,
        ]);
    }

    public function testValidationForInvalidProductDataFailure(): void
    {
        $response = $this->actingAsUser($this->user)->postJson('/products', []);

        $response->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors(['name', 'sku']);
    }

    public function testProductSkuMustBeUniqueFailure(): void
    {
        $existingProduct = $this->makeProduct(['sku' => 'SKU-1234']);

        $data = [
            'name' => $this->faker->word,
            'sku' => 'SKU-1234',
        ];

        $response = $this->actingAsUser($this->user)->postJson('/products', $data);

        $response->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors(['sku']);
    }

    public function testGuestCannotCreateProductFailure(): void
    {
        $data = [
            'name' => $this->faker->word,
            'sku' => $this->faker->unique()->numerify('SKU-####'),
        ];

        $response = $this->postJson('/products', $data);

        $response->assertStatus(Response::HTTP_UNAUTHORIZED);
    }

    public function testUserCanUpdateOwnProductSuccess(): void
    {
        $product = $this->makeProduct();

        $updatedData = [
            'name' => 'Updated Product Name',
            'sku' => $this->faker->unique()->numerify('SKU-####'),
        ];

        $response = $this->actingAsUser($this->user)->putJson("/products/{$product->id}", $updatedData);

        $response->assertStatus(Response::HTTP_NO_CONTENT);
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => $updatedData['name'],
            'sku' => $updatedData['sku'],
        ]);
    }

    public function testAdminCanUpdateAnyProductSuccess(): void
    {
        $otherUser = $this->createUser();
        $product = $this->makeProduct(['created_by' => $otherUser->id]);

        $admin = $this->createAdmin();
        $updatedData = [
            'name' => 'Updated Product Name',
        ];

        $response = $this->actingAsUser($admin)->putJson("/products/{$product->id}", $updatedData);

        $response->assertStatus(Response::HTTP_NO_CONTENT);
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => $updatedData['name'],
        ]);
    }

    public function testUserCannotUpdateProductWithoutPermissionFailure(): void
    {
        $otherUser = $this->createUser();
        $product = $this->makeProduct(['created_by' => $otherUser->id]);

        $updatedData = [
            'name' => 'Updated Product Name',
        ];

        $response = $this->actingAsUser($this->user)->putJson("/products/{$product->id}", $updatedData);

        $response->assertStatus(Response::HTTP_FORBIDDEN);
    }

    public function testUserCanViewOwnProductSuccess(): void
    {
        $product = $this->makeProduct();

        $response = $this->actingAsUser($this->user)->getJson("/products/{$product->id}");

        $response->assertStatus(Response::HTTP_OK)
            ->assertJsonStructure([
                'data' => [
                    'name',
                    'sku',
                    'shops',
                ],
            ]);
    }

    public function testAdminCanViewAnyProductSuccess(): void
    {
        $otherUser = $this->createUser();
        $product = $this->makeProduct(['created_by' => $otherUser->id]);

        $admin = $this->createAdmin();
        $response = $this->actingAsUser($admin)->getJson("/products/{$product->id}");

        $response->assertStatus(Response::HTTP_OK)
            ->assertJsonStructure([
                'data' => [
                    'name',
                    'sku',
                    'shops',
                ],
            ]);
    }

    public function testUserCannotViewProductWithoutPermissionFailure(): void
    {
        $otherUser = $this->createUser();
        $product = $this->makeProduct(['created_by' => $otherUser->id]);

        $response = $this->actingAsUser($this->user)->getJson("/products/{$product->id}");

        $response->assertStatus(Response::HTTP_FORBIDDEN);
    }

    public function testUserCanListOwnProductsSuccess(): void
    {
        Product::factory()->count(3)->create([
            'created_by' => $this->user->id,
        ]);

        $otherUser = User::factory()->create();
        Product::factory()->count(2)->create([
            'created_by' => $otherUser->id,
        ]);

        $response = $this->actingAsUser($this->user)->getJson('/products');

        $response->assertStatus(Response::HTTP_OK)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'name',
                        'sku',
                    ],
                ],
                'meta' => [
                    'pagination',
                ],
            ])
            ->assertJsonCount(3, 'data');
    }

    public function testAdminCanListAllProductsSuccess(): void
    {
        $otherUser = $this->createUser();
        Product::factory()->count(3)->create([
            'created_by' => $otherUser->id,
        ]);

        $admin = $this->createAdmin();
        Product::factory()->count(2)->create([
            'created_by' => $admin->id,
        ]);

        $response = $this->actingAsUser($admin)->getJson('/products');

        $response->assertStatus(Response::HTTP_OK)
            ->assertJsonCount(5, 'data');
    }

    public function testProductsCanBeFilteredByNameSuccess(): void
    {
        $this->makeProduct(['name' => 'Special Product']);
        $this->makeProduct(['name' => 'Regular Product']);

        $response = $this->actingAsUser($this->user)->getJson('/products?name=Special');

        $response->assertStatus(Response::HTTP_OK)
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['name' => 'Special Product']);
    }

    public function testProductsCanBeFilteredByPriceRangeSuccess(): void
    {
        $shop = $this->makeShop();
        $product1 = $this->makeProduct();
        $product2 = $this->makeProduct();
        $product3 = $this->makeProduct();

        $shop->products()->attach($product1->id, ['price' => 50.00, 'quantity' => 10]);
        $shop->products()->attach($product2->id, ['price' => 150.00, 'quantity' => 10]);
        $shop->products()->attach($product3->id, ['price' => 250.00, 'quantity' => 10]);

        $response = $this->actingAsUser($this->user)->getJson('/products?price_from=100&price_to=200');

        $response->assertStatus(Response::HTTP_OK);
        $this->assertCount(1, $response->json('data'));
    }

    public function testGuestCannotListProductsFailure(): void
    {
        $response = $this->getJson('/products');

        $response->assertStatus(Response::HTTP_UNAUTHORIZED);
    }

    public function testUserCanDeleteOwnProductSuccess(): void
    {
        $product = $this->makeProduct();

        $response = $this->actingAsUser($this->user)->deleteJson("/products/{$product->id}");

        $response->assertStatus(Response::HTTP_NO_CONTENT);
        $this->assertDatabaseMissing('products', [
            'id' => $product->id,
        ]);
    }

    public function testAdminCanDeleteAnyProductSuccess(): void
    {
        $otherUser = $this->createUser();
        $product = $this->makeProduct(['created_by' => $otherUser->id]);

        $admin = $this->createAdmin();
        $response = $this->actingAsUser($admin)->deleteJson("/products/{$product->id}");

        $response->assertStatus(Response::HTTP_NO_CONTENT);
        $this->assertDatabaseMissing('products', [
            'id' => $product->id,
        ]);
    }

    public function testUserCannotDeleteProductWithoutPermissionFailure(): void
    {
        $otherUser = $this->createUser();
        $product = $this->makeProduct(['created_by' => $otherUser->id]);

        $response = $this->actingAsUser($this->user)->deleteJson("/products/{$product->id}");

        $response->assertStatus(Response::HTTP_FORBIDDEN);
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
        ]);
    }

    public function testIndexReturnsPaginatedResultsSuccess(): void
    {
        Product::factory()->count(25)->create([
            'created_by' => $this->user->id,
        ]);

        $response = $this->actingAsUser($this->user)->getJson('/products');

        $response->assertStatus(Response::HTTP_OK)
            ->assertJsonStructure([
                'data',
                'meta' => [
                    'pagination' => [
                        'total',
                        'per_page',
                        'current_page',
                    ],
                ],
            ]);

        $this->assertGreaterThan(0, $response->json('meta.pagination.total'));
    }

    public function testProductByStoresReturnsShopsWithProductSuccess(): void
    {
        $product = $this->makeProduct();
        $shop1 = $this->makeShop();
        $shop2 = $this->makeShop();

        $product->shops()->attach([
            $shop1->id => ['price' => 100.00, 'quantity' => 10],
            $shop2->id => ['price' => 150.00, 'quantity' => 5],
        ]);

        $response = $this->actingAsUser($this->user)->getJson("/products/{$product->id}/shops");

        $response->assertStatus(Response::HTTP_OK)
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'email',
                        'company',
                        'createdBy',
                    ],
                ],
            ]);
    }

    /**
     * @param array<string, mixed> $attributes
     *
     * @return Product
     */
    private function makeProduct(array $attributes = []): Product
    {
        return Product::factory()->create(\array_merge([
            'created_by' => $this->user->id,
        ], $attributes));
    }

    private function makeShop(): Shop
    {
        return Shop::factory()->create([
            'company_id' => $this->company->id,
            'created_by' => $this->user->id,
        ]);
    }
}
