<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Distributor;
use Illuminate\Database\Seeder;

/**
 * Demo images and extra catalog items. Safe to repeat.
 *  - adds products for the applicant companies (database/data/demo_catalog.json)
 *  - gives every product with a public/images/products/{sku}.svg file that image
 *  - gives every company a logo from public/images/brands/{key}.svg
 * Replace image_path with a Cloudinary id ("cld:folder/name") or a URL at any time; this seeder only fills what is empty.
 */
class DemoCatalogSeeder extends Seeder
{
    /** company brand => logo file key */
    private const LOGOS = ['PRAN' => 'pran', 'Akij' => 'akij', 'Bengal Fresh' => 'bengal', 'FreshBite' => 'freshbite', 'DD Dairy' => 'dhakadairy', 'QuickMunch' => 'quickmunch', 'Sunrise' => 'sunrise'];

    private const KEYS = ['bengal' => 'Bengal Fresh', 'freshbite' => 'FreshBite', 'dhakadairy' => 'DD Dairy', 'quickmunch' => 'QuickMunch', 'sunrise' => 'Sunrise'];

    public function run(): void
    {
        $catalog = json_decode(file_get_contents(database_path('data/demo_catalog.json')), true)['products'];

        foreach ($catalog as $key => $list) {
            $company = Distributor::query()->where('brand', self::KEYS[$key])->first();
            if (! $company) {
                continue; // the admin demo data has not been seeded
            }
            foreach ($list as $p) {
                Product::withoutTenancy()->updateOrCreate(
                    ['distributor_id' => $company->id, 'sku' => $p['sku']],
                    ['name' => $p['name'], 'brand' => $p['brand'], 'category' => $p['category'], 'unit_price' => $p['price'], 'is_active' => true],
                );
            }
        }

        Product::withoutTenancy()->whereNull('image_path')->get()->each(function (Product $product) {
            $file = 'images/products/'.strtolower((string) $product->sku).'.svg';
            if (is_file(public_path($file))) {
                $product->forceFill(['image_path' => $file])->save();
            }
        });

        Distributor::query()->whereNull('logo_path')->get()->each(function (Distributor $company) {
            $file = 'images/brands/'.(self::LOGOS[$company->brand] ?? '').'.svg';
            if (isset(self::LOGOS[$company->brand]) && is_file(public_path($file))) {
                $company->forceFill(['logo_path' => $file])->save();
            }
        });
    }
}
