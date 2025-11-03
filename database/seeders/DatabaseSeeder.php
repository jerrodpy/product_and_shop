<?php

namespace Database\Seeders;

use App\Enums\RoleEnum;
use App\Models\Company;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run(): void
    {
        if (User::exists()) {
            return;
        }

        User::factory()->create([
            'email' => 'admin@admin.admin',
            'password' => 'admin',
            'role' => RoleEnum::admin,
        ]);

        $user = User::factory()->create([
            'email' => 'user@user.user',
            'password' => 'user',
            'role' => RoleEnum::user,
        ]);

        $companies = Company::factory()->count(11)->create([
            'user_id' => $user->id,
            'created_by' => $user->id,
        ]);

        $products = Product::factory()->count(50)->create([
            'created_by' => $user->id,
        ]);

        $companies->each(function (Company $company) use ($user, $products) {
            $shops = Shop::factory()->count(\rand(2, 5))->create([
                'company_id' => $company->id,
                'created_by' => $user->id,
            ]);

            $shops->each(function (Shop $shop) use ($products) {
                $selectedProducts = $products->random(\rand(5, 20));

                $pivotData = [];
                foreach ($selectedProducts as $product) {
                    $pivotData[$product->id] = [
                        'price' => \fake()->randomFloat(2, 10, 1000),
                        'quantity' => \fake()->numberBetween(0, 100),
                        'availability' => \fake()->boolean(80),
                    ];
                }

                $shop->products()->attach($pivotData);
            });
        });
    }
}
