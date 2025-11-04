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

class ProductShopControllerTest extends TestCase
{
    use RefreshDatabase;
    use WithFaker;

    protected User $user;

    protected Company $company;

    protected Shop $shop;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->createUser();
        $this->company = $this->user->companies()->firstOrFail();
        $this->shop = $this->makeShop();
    }

    public function testCanListProductsInShopSuccess(): void
    {
        $product1 = $this->makeProduct();
        $product2 = $this->makeProduct();

        $this->shop->products()->attach([
            $product1->id => ['price' => 100.00, 'quantity' => 10, 'availability' => true],
            $product2->id => ['price' => 200.00, 'quantity' => 5, 'availability' => false],
        ]);

        $response = $this->actingAsUser($this->user)->getJson("/shops/{$this->shop->id}/products");

        $response->assertStatus(Response::HTTP_OK)
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'sku',
                        'price',
                        'quantity',
                        'availability',
                    ],
                ],
            ]);
    }

    public function testCanAttachProductToShopSuccess(): void
    {
        $product = $this->makeProduct();

        $data = [
            'product_id' => $product->id,
            'price' => 150,
            'quantity' => 20,
            'availability' => true,
        ];

        $response = $this->actingAsUser($this->user)->postJson("/shops/{$this->shop->id}/products", $data);

        $response->assertStatus(Response::HTTP_NO_CONTENT);
        $this->assertDatabaseHas('product_shop', [
            'product_id' => $product->id,
            'shop_id' => $this->shop->id,
            'price' => 150.00,
            'quantity' => 20,
            'availability' => true,
        ]);
    }

    public function testCanAttachProductWithoutAvailabilitySuccess(): void
    {
        $product = $this->makeProduct();

        $data = [
            'product_id' => $product->id,
            'price' => 100,
            'quantity' => 10,
        ];

        $response = $this->actingAsUser($this->user)->postJson("/shops/{$this->shop->id}/products", $data);

        $response->assertStatus(Response::HTTP_NO_CONTENT);
        $this->assertDatabaseHas('product_shop', [
            'product_id' => $product->id,
            'shop_id' => $this->shop->id,
        ]);
    }

    public function testValidationForInvalidAttachDataFailure(): void
    {
        $response = $this->actingAsUser($this->user)->postJson("/shops/{$this->shop->id}/products", []);

        $response->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors(['product_id', 'price', 'quantity']);
    }

    public function testCannotAttachNonExistentProductFailure(): void
    {
        $data = [
            'product_id' => 99999,
            'price' => 100,
            'quantity' => 10,
        ];

        $response = $this->actingAsUser($this->user)->postJson("/shops/{$this->shop->id}/products", $data);

        $response->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors(['product_id']);
    }

    public function testCanUpdateProductInShopSuccess(): void
    {
        $product = $this->makeProduct();

        $this->shop->products()->attach($product->id, [
            'price' => 100.00,
            'quantity' => 10,
            'availability' => false,
        ]);

        $updatedData = [
            'price' => 200,
            'quantity' => 25,
            'availability' => true,
        ];

        $response = $this->actingAsUser($this->user)->putJson("/shops/{$this->shop->id}/products/{$product->id}", $updatedData);

        $response->assertStatus(Response::HTTP_NO_CONTENT);
        $this->assertDatabaseHas('product_shop', [
            'product_id' => $product->id,
            'shop_id' => $this->shop->id,
            'price' => 200.00,
            'quantity' => 25,
            'availability' => true,
        ]);
    }

    public function testCanPartiallyUpdateProductInShopSuccess(): void
    {
        $product = $this->makeProduct();

        $this->shop->products()->attach($product->id, [
            'price' => 100.00,
            'quantity' => 10,
            'availability' => false,
        ]);

        $updatedData = [
            'price' => 150,
        ];

        $response = $this->actingAsUser($this->user)->putJson("/shops/{$this->shop->id}/products/{$product->id}", $updatedData);

        $response->assertStatus(Response::HTTP_NO_CONTENT);
        $this->assertDatabaseHas('product_shop', [
            'product_id' => $product->id,
            'shop_id' => $this->shop->id,
            'price' => 150.00,
            'quantity' => 10,
            'availability' => false,
        ]);
    }

    public function testCanDetachProductFromShopSuccess(): void
    {
        $product = $this->makeProduct();

        $this->shop->products()->attach($product->id, [
            'price' => 100.00,
            'quantity' => 10,
        ]);

        $response = $this->actingAsUser($this->user)->deleteJson("/shops/{$this->shop->id}/products/{$product->id}");

        $response->assertStatus(Response::HTTP_NO_CONTENT);
        $this->assertDatabaseMissing('product_shop', [
            'product_id' => $product->id,
            'shop_id' => $this->shop->id,
        ]);
    }

    public function testGuestCannotListProductsInShopFailure(): void
    {
        $response = $this->getJson("/shops/{$this->shop->id}/products");

        $response->assertStatus(Response::HTTP_UNAUTHORIZED);
    }

    public function testGuestCannotAttachProductToShopFailure(): void
    {
        $product = $this->makeProduct();

        $data = [
            'product_id' => $product->id,
            'price' => 100,
            'quantity' => 10,
        ];

        $response = $this->postJson("/shops/{$this->shop->id}/products", $data);

        $response->assertStatus(Response::HTTP_UNAUTHORIZED);
    }

    public function testGuestCannotUpdateProductInShopFailure(): void
    {
        $product = $this->makeProduct();

        $this->shop->products()->attach($product->id, ['price' => 100.00, 'quantity' => 10]);

        $data = [
            'price' => 200,
        ];

        $response = $this->putJson("/shops/{$this->shop->id}/products/{$product->id}", $data);

        $response->assertStatus(Response::HTTP_UNAUTHORIZED);
    }

    public function testGuestCannotDetachProductFromShopFailure(): void
    {
        $product = $this->makeProduct();

        $this->shop->products()->attach($product->id, ['price' => 100.00, 'quantity' => 10]);

        $response = $this->deleteJson("/shops/{$this->shop->id}/products/{$product->id}");

        $response->assertStatus(Response::HTTP_UNAUTHORIZED);
    }

    public function testCanAttachMultipleProductsToSameShopSuccess(): void
    {
        $product1 = $this->makeProduct();
        $product2 = $this->makeProduct();

        $this->actingAsUser($this->user)->postJson("/shops/{$this->shop->id}/products", [
            'product_id' => $product1->id,
            'price' => 100,
            'quantity' => 10,
        ])->assertStatus(Response::HTTP_NO_CONTENT);

        $this->actingAsUser($this->user)->postJson("/shops/{$this->shop->id}/products", [
            'product_id' => $product2->id,
            'price' => 200,
            'quantity' => 20,
        ])->assertStatus(Response::HTTP_NO_CONTENT);

        $this->assertDatabaseHas('product_shop', [
            'product_id' => $product1->id,
            'shop_id' => $this->shop->id,
        ]);
        $this->assertDatabaseHas('product_shop', [
            'product_id' => $product2->id,
            'shop_id' => $this->shop->id,
        ]);
    }

    public function testCanAttachSameProductToMultipleShopsSuccess(): void
    {
        $shop1 = $this->makeShop();
        $shop2 = $this->makeShop();
        $product = $this->makeProduct();

        $this->actingAsUser($this->user)->postJson("/shops/{$shop1->id}/products", [
            'product_id' => $product->id,
            'price' => 100,
            'quantity' => 10,
        ])->assertStatus(Response::HTTP_NO_CONTENT);

        $this->actingAsUser($this->user)->postJson("/shops/{$shop2->id}/products", [
            'product_id' => $product->id,
            'price' => 150,
            'quantity' => 15,
        ])->assertStatus(Response::HTTP_NO_CONTENT);

        $this->assertDatabaseHas('product_shop', [
            'product_id' => $product->id,
            'shop_id' => $shop1->id,
            'price' => 100.00,
        ]);
        $this->assertDatabaseHas('product_shop', [
            'product_id' => $product->id,
            'shop_id' => $shop2->id,
            'price' => 150.00,
        ]);
    }

    public function testProductPivotDataIsReturnedCorrectlySuccess(): void
    {
        $product = $this->makeProduct();
        $this->shop->products()->attach($product->id, [
            'price' => 99.99,
            'quantity' => 42,
            'availability' => true,
        ]);

        $response = $this->actingAsUser($this->user)->getJson("/shops/{$this->shop->id}/products");

        $response->assertStatus(Response::HTTP_OK)
            ->assertJsonFragment([
                'id' => $product->id,
                'price' => 99.99,
                'quantity' => 42,
                'availability' => true,
            ]);
    }

    private function makeProduct(): Product
    {
        return Product::factory()->create([
            'created_by' => $this->user->id,
        ]);
    }

    private function makeShop(): Shop
    {
        return Shop::factory()->create([
            'company_id' => $this->company->id,
            'created_by' => $this->user->id,
        ]);
    }
}
