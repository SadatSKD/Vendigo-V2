<?php

use App\Models\Machine;
use App\Models\MachineSlot;
use App\Models\Product;
use App\Models\Replenisher;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

/*
| The "how does our system handle that" proof: two customers press Buy on the last item at the same moment.
| Real separate PHP processes hit the real database, so this is genuine contention, not a simulation.
| Not wrapped in a transaction (that would hide the data from the other processes): tables are truncated afterwards.
*/
uses(TestCase::class, DatabaseTruncation::class);

afterEach(fn () => $this->truncateTablesForAllConnections());

test('two simultaneous purchases of the last item produce exactly one sale', function () {
    config(['vendigo.simulator.key' => 'demo-simulator-key']);
    $company = Replenisher::factory()->create();
    $machine = Machine::factory()->active($company)->create(['code' => 'VND-9001']);
    $product = Product::factory()->create(['replenisher_id' => $company->id, 'unit_price' => 30]);
    MachineSlot::factory()->create(['machine_id' => $machine->id, 'slot_code' => 'A1', 'product_id' => $product->id, 'capacity' => 10, 'current_qty' => 1]);

    $script = base_path('tests/Support/buy.php');
    $results = Process::pool(fn ($pool) => [
        $pool->env(['APP_ENV' => 'testing'])->command([PHP_BINARY, $script, 'VND-9001', 'A1']),
        $pool->env(['APP_ENV' => 'testing'])->command([PHP_BINARY, $script, 'VND-9001', 'A1']),
        $pool->env(['APP_ENV' => 'testing'])->command([PHP_BINARY, $script, 'VND-9001', 'A1']),
    ])->start()->wait();

    $codes = $results->collect()->map(fn ($r) => trim($r->output()))->sort()->values()->all();

    expect($codes)->toBe(['201', '409', '409']);
    expect(MachineSlot::where('slot_code', 'A1')->value('current_qty'))->toBe(0);
    expect(DB::table('sales')->where('machine_id', $machine->id)->count())->toBe(1);
});
