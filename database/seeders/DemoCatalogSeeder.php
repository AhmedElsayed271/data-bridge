<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoCatalogSeeder extends Seeder
{
    public function run()
    {
        $demoMerchant = Merchant::firstOrCreate(
            ['email' => 'demo@merchant.local'],
            [
                'name' => 'Demo Merchant',
                'phone' => '01000000001',
                'password' => Hash::make('merchant123'),
                'status' => 1,
                'can_create_products' => true,
                'can_edit_products' => true,
                'can_delete_products' => true,
                'can_upload_images' => true,
            ]
        );

        $testMerchant = Merchant::where('email', 'merchant@test.local')->first() ?? $demoMerchant;

        // Level 0: Categories
        $furniture = $this->category('Furniture', 'أثاث');
        $homeKitchen = $this->category('Home & Kitchen', 'المنزل والمطبخ');

        // Level 1: Collections (products attach here)
        $mattresses = $this->category('Mattresses', 'مراتب', $furniture);
        $chairs = $this->category('Chairs', 'كراسي', $furniture);
        $tables = $this->category('Tables', 'طاولات', $furniture);
        $lighting = $this->category('Lighting', 'إضاءة', $homeKitchen);
        $kitchenTools = $this->category('Kitchen Tools', 'أدوات مطبخ', $homeKitchen);

        // Level 2: Parent Collections
        $this->category('Foldable Mattresses', 'مراتب قابلة للطي', $mattresses);
        $this->category('Office Chairs', 'كراسي مكاتب', $chairs);

        $products = [
            // sku, en name, ar name, en desc, ar desc, price, qty, status, collection, merchant, images
            ['DEMO-MATT-001', 'Foldable Velvet Mattress 180x60', 'مرتبة مخمل قابلة للطي 180x60', 'High-density foam mattress with soft velvet fabric, folds into three sections.', 'مرتبة إسفنج عالية الكثافة بقماش مخمل ناعم، تُطوى على ثلاثة أقسام.', 1650, 10, 1, $mattresses, $demoMerchant, 3],
            ['DEMO-MATT-002', 'Waterproof Foldable Mattress 180x120', 'مرتبة قابلة للطي مقاومة للماء 180x120', 'Waterproof foam mattress for home, guests and travel.', 'مرتبة إسفنج مقاومة للماء للمنزل والضيوف والسفر.', 2750, 3, 1, $mattresses, $demoMerchant, 2],
            ['DEMO-CHAIR-001', 'Comfortable Office Chair', 'كرسي مكتب مريح', 'Ergonomic office chair with adjustable backrest and sturdy base.', 'كرسي مكتب مريح بظهر قابل للتعديل وقاعدة متينة.', 1299, 25, 1, $chairs, $testMerchant, 2],
            ['DEMO-CHAIR-002', 'Dining Chair Set of 4', 'طقم كراسي سفرة من 4 قطع', 'Set of four dining chairs with cushioned seats.', 'طقم أربعة كراسي سفرة بمقاعد مبطنة.', 2499, 0, 1, $chairs, $testMerchant, 2],
            ['DEMO-TABLE-001', 'Wooden Work Desk', 'مكتب خشبي للعمل', 'Practical wooden desk with side drawers and wide surface.', 'مكتب خشبي عملي بأدراج جانبية وسطح واسع.', 3499, 8, 1, $tables, $demoMerchant, 2],
            ['DEMO-TABLE-002', 'Coffee Table', 'طاولة قهوة', 'Simple coffee table for living rooms.', 'طاولة قهوة بسيطة لغرف المعيشة.', 899, 2, 0, $tables, $demoMerchant, 1],
            ['DEMO-LIGHT-001', 'LED Desk Lamp', 'مصباح مكتب LED', 'Dimmable LED desk lamp with flexible arm.', 'مصباح مكتب LED قابل للتعتيم بذراع مرن.', 349, 30, 1, $lighting, $testMerchant, 2],
            ['DEMO-LIGHT-002', 'Modern Ceiling Light', 'إضاءة سقف عصرية', 'Modern ceiling light for bedrooms and living rooms.', 'إضاءة سقف عصرية لغرف النوم والمعيشة.', 599, 12, 0, $lighting, $demoMerchant, 1],
            ['DEMO-KITCHEN-001', 'Knife Set with Block', 'طقم سكاكين مع حامل', 'Six-piece stainless steel knife set with wooden block.', 'طقم ستة سكاكين ستانلس مع حامل خشبي.', 449, 15, 1, $kitchenTools, $testMerchant, 2],
            ['DEMO-KITCHEN-002', 'Electric Kettle 1.8L', 'غلاية كهربائية 1.8 لتر', 'Fast-boiling 1.8 liter electric kettle with auto shut-off.', 'غلاية كهربائية سريعة بسعة 1.8 لتر وإيقاف تلقائي.', 299, 0, 1, $kitchenTools, $demoMerchant, 2],
            // Incomplete products with varying completion percentages (for testing filters/badges):
            // 22% - SKU + images only
            ['DEMO-PARTIAL-001', null, null, null, null, null, 0, 1, null, $testMerchant, 2],
            // 33% - images + SKU + collection only (admin skeleton)
            ['DEMO-PARTIAL-002', null, null, null, null, null, 0, 1, $mattresses, $demoMerchant, 2],
            // 44% - English name + SKU + collection + images
            ['DEMO-PARTIAL-003', 'Partial English Name Chair', null, null, null, null, 0, 1, $chairs, $testMerchant, 1],
            // 67% - names in both languages + price + SKU + collection + images (no description/quantity)
            ['DEMO-PARTIAL-004', 'Price Only Table', 'طاولة بالسعر فقط', null, null, 199, 0, 1, $tables, $demoMerchant, 2],
            // 78% - names + English description + price + SKU + collection + images (no quantity)
            ['DEMO-PARTIAL-005', 'Almost There Lamp', 'مصباح قريب الاكتمال', 'A lamp missing a few details.', null, 150, 0, 1, $lighting, $testMerchant, 2],
            // 89% - everything except the Arabic description
            ['DEMO-PARTIAL-006', 'Nearly Complete Kettle', 'غلاية قريبة الاكتمال', 'An almost complete electric kettle listing.', null, 259, 9, 1, $kitchenTools, $demoMerchant, 1],
        ];

        foreach ($products as [$sku, $nameEn, $nameAr, $descEn, $descAr, $price, $quantity, $status, $collection, $merchant, $imageCount]) {
            $product = Product::updateOrCreate(
                ['sku' => $sku],
                [
                    'merchant_id' => $merchant->id,
                    'category_id' => $collection?->id,
                    'price' => $price,
                    'quantity' => $quantity,
                    'status' => $status,
                    'created_by_type' => 'user',
                    'created_by_id' => 1,
                    'en' => ['name' => $nameEn, 'description' => $descEn],
                    'ar' => ['name' => $nameAr, 'description' => $descAr],
                ]
            );

            if ($product->images()->count() === 0) {
                for ($i = 1; $i <= $imageCount; $i++) {
                    ProductImage::create([
                        'product_id' => $product->id,
                        'path' => 'https://picsum.photos/seed/' . strtolower($sku) . '-' . $i . '/800/600',
                        'original_name' => strtolower($sku) . '-' . $i . '.jpg',
                        'sort_order' => $i,
                        'uploaded_by_type' => 'user',
                        'uploaded_by_id' => 1,
                    ]);
                }
            }
        }
    }

    private function category($nameEn, $nameAr, $parent = null)
    {
        $existing = Category::whereHas('translations', function ($query) use ($nameEn) {
            $query->where('locale', 'en')->where('name', $nameEn);
        })->withTrashed()->first();

        if ($existing) {
            $existing->restore();

            return $existing;
        }

        return Category::create([
            'parent_id' => $parent?->id,
            'en' => ['name' => $nameEn],
            'ar' => ['name' => $nameAr],
        ]);
    }
}
