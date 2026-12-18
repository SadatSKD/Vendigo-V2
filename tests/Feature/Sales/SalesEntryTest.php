<?php

use App\Enums\SaleSource;
use App\Models\Machine;
use App\Models\Product;
use App\Models\Replenisher;
use App\Models\Sale;
use App\Models\SalesImportBatch;
use App\Models\User;
use Illuminate\Http\UploadedFile;

function salesCompany(string $code = 'VND-9001'): array
{
    $company = Replenisher::factory()->create();
    $owner = User::factory()->replenisher()->create(['replenisher_id' => $company->id]);
    $company->update(['owner_user_id' => $owner->id]);
    $machine = Machine::factory()->active($company)->create(['code' => $code]);
    Product::factory()->create(['replenisher_id' => $company->id, 'name' => 'Mango Drink', 'unit_price' => 25]);

    return [$owner, $company, $machine];
}

function csv(array $lines): UploadedFile
{
    return UploadedFile::fake()->createWithContent('sales.csv', "machine_code,product,quantity,unit_price,sold_at\n".implode("\n", $lines)."\n");
}

test('a 10-row CSV with 2 bad rows imports 8 and reports the 2 with row numbers and reasons', function () {
    [$owner] = salesCompany();
    $good = fn ($i) => "VND-9001,Mango Drink,{$i},,2026-12-0".(($i % 9) + 1).' 10:00';
    $lines = array_map($good, range(1, 8));
    array_splice($lines, 2, 0, ['VND-9001,Mango Drink,abc,25,2026-12-01 10:00']);   // row 4: bad quantity
    array_splice($lines, 6, 0, ['NOPE-1,Mango Drink,2,25,2026-12-01 10:00']);      // row 8: unknown machine

    $this->actingAs($owner)->post(route('company.sales.upload'), ['file' => csv($lines)])->assertRedirect();

    $batch = SalesImportBatch::withoutTenancy()->firstOrFail();
    expect($batch->rows_total)->toBe(10)->and($batch->rows_ok)->toBe(8)->and($batch->rows_failed)->toBe(2);
    expect(collect($batch->errors)->pluck('row')->all())->toBe([4, 8]);
    expect(Sale::withoutTenancy()->where('source', SaleSource::Csv->value)->count())->toBe(8);
    expect(Sale::withoutTenancy()->first()->unit_price)->toBe('25.00'); // catalog default

    $this->get(route('company.sales.errors', $batch))->assertOk()->streamedContent();
    expect($this->get(route('company.sales.errors', $batch))->streamedContent())->toContain('Unknown machine');
});

test('rows for another company\'s machine or a future date are rejected', function () {
    [$owner] = salesCompany();
    [, , $theirs] = salesCompany('VND-9002');

    $this->actingAs($owner)->post(route('company.sales.upload'), ['file' => csv(['VND-9002,Mango Drink,1,25,2026-12-01 10:00', 'VND-9001,Mango Drink,1,25,2099-01-01 10:00'])]);

    expect(Sale::withoutTenancy()->count())->toBe(0)->and(SalesImportBatch::withoutTenancy()->first()->rows_failed)->toBe(2);
});

test('all-or-nothing saves nothing when any row is bad', function () {
    [$owner] = salesCompany();

    $this->actingAs($owner)->post(route('company.sales.upload'), ['file' => csv(['VND-9001,Mango Drink,1,25,2026-12-01 10:00', 'VND-9001,Ghost,1,25,2026-12-01 10:00']), 'all_or_nothing' => 1]);

    expect(Sale::withoutTenancy()->count())->toBe(0)->and(SalesImportBatch::withoutTenancy()->first()->rows_ok)->toBe(0);
});

test('manual entry records a sale at the catalog price', function () {
    [$owner] = salesCompany();

    $this->actingAs($owner)->post(route('company.sales.manual'), ['machine_code' => 'VND-9001', 'product' => 'mango drink', 'quantity' => 3, 'sold_at' => '2026-12-01 09:00'])->assertSessionHas('success');

    $sale = Sale::withoutTenancy()->firstOrFail();
    expect($sale->source)->toBe(SaleSource::Manual)->and((float) $sale->total)->toBe(75.0);
});

test('a bad manual entry shows the reason and saves nothing', function () {
    [$owner] = salesCompany();

    $this->actingAs($owner)->post(route('company.sales.manual'), ['machine_code' => 'VND-9001', 'product' => 'Mango Drink', 'quantity' => 0, 'sold_at' => '2026-12-01 09:00'])->assertSessionHasErrors('sale');

    expect(Sale::withoutTenancy()->count())->toBe(0);
});

test('the import page, template and admin page open; other roles are blocked', function () {
    [$owner] = salesCompany();
    $this->actingAs($owner)->get(route('company.sales.import'))->assertOk()->assertSee('CSV import');
    expect($this->get(route('company.sales.template'))->streamedContent())->toContain('machine_code');
    auth()->forgetGuards();
    $this->actingAs(User::factory()->admin()->create())->get(route('admin.sales.import'))->assertOk();
    auth()->forgetGuards();
    $this->actingAs(User::factory()->create())->get(route('company.sales.import'))->assertForbidden();
});

test('a company cannot download another company\'s error report', function () {
    [$owner] = salesCompany();
    [$other] = salesCompany('VND-9003');
    $this->actingAs($other)->post(route('company.sales.upload'), ['file' => csv(['X,Y,1,1,2026-12-01 10:00'])]);
    $batch = SalesImportBatch::withoutTenancy()->firstOrFail();
    auth()->forgetGuards();

    $this->actingAs($owner)->get(route('company.sales.errors', $batch))->assertNotFound();
});
