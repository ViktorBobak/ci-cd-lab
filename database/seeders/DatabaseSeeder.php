<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\LoyaltyCard;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Receipt;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $categoryNames = [
                ['Молочна продукція', 'molochna-produktsiia', 7.0],
                ['Хлібобулочні вироби', 'khlibobulochni-vyroby', 7.0],
                ['Бакалія', 'bakaliia', 20.0],
                ['Напої', 'napoi', 20.0],
                ['Побутова хімія', 'pobutova-khimiia', 20.0],
            ];

            $categories = collect($categoryNames)->map(fn (array $row): Category => Category::create([
                'name' => $row[0],
                'slug' => $row[1],
                'description' => 'Категорія супермаркету «'.$row[0].'»',
                'tax_rate' => $row[2],
                'is_active' => true,
            ]));

            $suppliers = Supplier::factory()->count(8)->create();

            // 24 товари: по 4–6 у кожній категорії; кожен має 1–2 постачальників через M:M.
            for ($i = 0; $i < 24; $i++) {
                $category = $categories[$i % $categories->count()];
                $product = Product::factory()->create([
                    'category_id' => $category->id,
                    'is_active' => true,
                ]);

                $chosenSuppliers = $suppliers->random(rand(1, 2));
                $pivot = [];
                $isPrimary = true;
                foreach ($chosenSuppliers as $supplier) {
                    $pivot[$supplier->id] = [
                        'supply_price' => round($product->cost_price * rand(92, 105) / 100, 2),
                        'lead_time_days' => rand(1, 7),
                        'is_primary' => $isPrimary,
                    ];
                    $isPrimary = false;
                }
                $product->suppliers()->attach($pivot);
            }

            $managerUser = User::factory()->create([
                'name' => 'Олена Коваль',
                'email' => 'manager@supermarket.test',
                'phone' => '+380501110001',
                'role' => 'manager',
            ]);
            $manager = Employee::factory()->create([
                'user_id' => $managerUser->id,
                'employee_code' => 'EMP-0001',
                'position' => 'manager',
                'hire_date' => '2023-02-01',
                'hourly_rate' => 320.00,
                'shift_status' => 'on_shift',
            ]);

            $cashiers = collect([
                ['Ірина Мельник', 'cashier1@supermarket.test', 'EMP-0002'],
                ['Андрій Бондар', 'cashier2@supermarket.test', 'EMP-0003'],
                ['Марія Шевченко', 'cashier3@supermarket.test', 'EMP-0004'],
            ])->map(function (array $row, int $index): Employee {
                $user = User::factory()->create([
                    'name' => $row[0],
                    'email' => $row[1],
                    'phone' => '+38050111000'.($index + 2),
                    'role' => 'cashier',
                ]);

                return Employee::factory()->create([
                    'user_id' => $user->id,
                    'employee_code' => $row[2],
                    'position' => 'cashier',
                    'hire_date' => '2024-0'.($index + 1).'-15',
                    'hourly_rate' => 180.00 + $index * 15,
                    'shift_status' => 'on_shift',
                ]);
            });

            $employees = $cashiers->prepend($manager);

            $customers = Customer::factory()->count(8)->create();
            foreach ($customers as $customer) {
                LoyaltyCard::factory()->for($customer)->create();
            }

            $products = Product::query()->with('category')->get();

            for ($i = 0; $i < 12; $i++) {
                $employee = $cashiers[$i % $cashiers->count()];
                $customer = $customers[$i % $customers->count()];
                $card = $customer->loyaltyCard;
                $discountPercent = (float) $card->discount_percent;

                $sale = Sale::factory()->for($employee)->for($customer)->create([
                    'status' => 'completed',
                    'subtotal' => 0,
                    'discount_total' => 0,
                    'vat_total' => 0,
                    'total' => 0,
                ]);

                $subtotal = 0.0;
                $discountTotal = 0.0;
                $vatTotal = 0.0;

                foreach ($products->random(rand(2, 3)) as $product) {
                    $quantity = rand(1, 4);
                    $unitPrice = (float) $product->price;
                    $lineSubtotal = round($unitPrice * $quantity, 2);
                    $lineDiscount = round($lineSubtotal * $discountPercent / 100, 2);
                    $lineTotal = round($lineSubtotal - $lineDiscount, 2);
                    $vatAmount = round($lineTotal * (float) $product->vat_rate / (100 + (float) $product->vat_rate), 2);

                    SaleItem::create([
                        'sale_id' => $sale->id,
                        'product_id' => $product->id,
                        'quantity' => $quantity,
                        'unit_price' => $unitPrice,
                        'discount_percent' => $discountPercent,
                        'vat_amount' => $vatAmount,
                        'line_total' => $lineTotal,
                    ]);

                    $subtotal += $lineSubtotal;
                    $discountTotal += $lineDiscount;
                    $vatTotal += $vatAmount;
                }

                $total = round($subtotal - $discountTotal, 2);
                $sale->update([
                    'subtotal' => round($subtotal, 2),
                    'discount_total' => round($discountTotal, 2),
                    'vat_total' => round($vatTotal, 2),
                    'total' => $total,
                ]);

                $method = $i % 2 === 0 ? 'cash' : 'card';
                Payment::factory()->for($sale)->create([
                    'method' => $method,
                    'amount' => $method === 'cash' ? ceil($total / 50) * 50 : $total,
                    'change_amount' => $method === 'cash' ? round(ceil($total / 50) * 50 - $total, 2) : 0,
                    'transaction_ref' => $method === 'card' ? 'TX-'.str_pad((string) (100000 + $i), 8, '0', STR_PAD_LEFT) : null,
                    'status' => 'approved',
                    'paid_at' => now()->subDays(12 - $i),
                ]);

                Receipt::factory()->for($sale)->create([
                    'number' => 'R-'.str_pad((string) (1001 + $i), 6, '0', STR_PAD_LEFT),
                    'fiscal_number' => 'FN-'.str_pad((string) (70000000 + $i), 8, '0', STR_PAD_LEFT),
                    'issued_at' => now()->subDays(12 - $i),
                    'total' => $total,
                    'vat_total' => round($vatTotal, 2),
                    'print_status' => 'printed',
                ]);
            }
        });
    }
}
