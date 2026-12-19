<?php

use App\Models\Machine;
use App\Models\MachineSlot;
use App\Models\Product;
use App\Models\Distributor;
use App\Support\ImageUrl;

test('image values resolve to a file, a URL or a Cloudinary id', function () {
    config(['vendigo.cloudinary.cloud_name' => 'democloud']);

    expect(ImageUrl::resolve(null))->toBeNull()
        ->and(ImageUrl::resolve('https://cdn.example.com/a.png'))->toBe('https://cdn.example.com/a.png')
        ->and(ImageUrl::resolve('cld:vendigo/frooto'))->toBe('https://res.cloudinary.com/democloud/image/upload/f_auto,q_auto,w_400/vendigo/frooto')
        ->and(ImageUrl::resolve('images/products/prn-frt.svg'))->toEndWith('/images/products/prn-frt.svg')
        ->and(ImageUrl::resolve('images/products/does-not-exist.png'))->toBeNull();

    config(['vendigo.cloudinary.cloud_name' => null]);
    expect(ImageUrl::resolve('cld:vendigo/frooto'))->toBeNull();
});

test('the public machine API carries product images and the brand logo, nothing about stock counts', function () {
    $company = Distributor::factory()->create(['brand' => 'PRAN', 'logo_path' => 'images/brands/pran.svg']);
    $machine = Machine::factory()->active($company)->create();
    $product = Product::factory()->create(['distributor_id' => $company->id, 'image_path' => 'https://cdn.example.com/p.png']);
    MachineSlot::factory()->create(['machine_id' => $machine->id, 'product_id' => $product->id, 'current_qty' => 5]);

    $json = $this->getJson(route('api.public.machines'))->assertOk()->json('data.0');

    expect($json['products'][0]['image'])->toBe('https://cdn.example.com/p.png')->and($json['logo'])->toEndWith('/images/brands/pran.svg');
    expect(json_encode($json))->not->toContain('current_qty');
});

test('the demo catalog seeder gives every seeded product an image', function () {
    $this->seed();

    expect(Product::withoutTenancy()->whereNull('image_path')->count())->toBe(0)
        ->and(Product::withoutTenancy()->count())->toBeGreaterThanOrEqual(27)
        ->and(Distributor::whereNull('logo_path')->count())->toBe(0);
});
