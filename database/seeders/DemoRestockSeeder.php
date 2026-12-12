<?php

namespace Database\Seeders;

use App\Models\Machine;
use App\Models\Replenishment;
use App\Models\RestockNotice;
use App\Models\RestockTask;
use App\Models\StockEntry;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Restock notices, tasks and replenishment history for the company and operator pages (database/data/demo_restock.json).
 * Runs after DemoAdminDataSeeder. Idempotent: its rows are cleared and re-created from the file.
 */
class DemoRestockSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(file_get_contents(database_path('data/demo_restock.json')), true);
        $machines = Machine::with('slots')->get()->keyBy('code');
        $operators = User::whereNotNull('user_code')->pluck('id', 'user_code');
        $threshold = (int) config('vendigo.defaults.low_stock_threshold', 3);

        DB::transaction(function () use ($data, $machines, $operators, $threshold) {
            DB::table('stock_entries')->where('source', 'restock')->delete();
            foreach (['replenishment_items', 'replenishments', 'restock_task_items', 'restock_tasks', 'restock_notices'] as $table) {
                DB::table($table)->delete();
            }

            $notices = [];
            foreach ($data['notices'] as $row) {
                $m = $machines[$row['machine']] ?? null;
                if (! $m?->replenisher_id) {
                    continue;
                }
                $notices[$m->code] = RestockNotice::withoutTenancy()->create([
                    'machine_id' => $m->id, 'replenisher_id' => $m->replenisher_id, 'reason' => $row['reason'],
                    'status' => $row['status'], 'created_at' => now()->subHours($row['hours_ago']), 'updated_at' => now()->subHours($row['hours_ago']),
                ]);
            }

            foreach ($data['tasks'] as $row) {
                $m = $machines[$row['machine']] ?? null;
                if (! $m?->replenisher_id) {
                    continue;
                }
                $done = $row['status'] === 'completed';
                $when = now()->addDays($row['scheduled_in_days']);
                $task = RestockTask::withoutTenancy()->create([
                    'machine_id' => $m->id, 'replenisher_id' => $m->replenisher_id, 'operator_id' => $operators[$row['operator']] ?? null,
                    'notice_id' => $row['source'] === 'notice' ? ($notices[$m->code]->id ?? null) : null,
                    'source' => $row['source'], 'status' => $row['status'], 'scheduled_for' => $when->toDateString(),
                    'started_at' => in_array($row['status'], ['in_progress', 'completed']) ? $when->copy()->setTime(9, 30) : null,
                    'completed_at' => $done ? $when->copy()->setTime(11, 10) : null,
                ]);

                $slots = $m->slots->filter(fn ($s) => $s->current_qty <= $threshold || $done)->take($done ? 3 : 8);
                foreach ($slots as $slot) {
                    $task->items()->create([
                        'machine_slot_id' => $slot->id, 'product_id' => $slot->product_id, 'suggested_qty' => max(1, $slot->capacity - $slot->current_qty),
                        'restocked_qty' => $done ? max(1, $slot->capacity - $slot->current_qty) : null,
                        'collected_at' => $done || $row['status'] === 'in_progress' ? $when->copy()->setTime(9, 45) : null,
                        'done_at' => $done ? $when->copy()->setTime(11, 0) : null,
                    ]);
                }
            }

            foreach ($data['replenishments'] as $row) {
                $m = $machines[$row['machine']] ?? null;
                if (! $m?->replenisher_id) {
                    continue;
                }
                $at = now()->subDays($row['days_ago'])->setTime(10, 15);
                $rep = Replenishment::withoutTenancy()->create([
                    'machine_id' => $m->id, 'replenisher_id' => $m->replenisher_id, 'operator_id' => $operators[$row['operator']] ?? null, 'performed_at' => $at,
                ]);
                foreach ($m->slots->take($row['slots']) as $i => $slot) {
                    $before = ($i * 2) % 4;
                    StockEntry::create(['machine_slot_id' => $slot->id, 'machine_id' => $m->id, 'qty_before' => $before, 'qty_after' => $slot->capacity, 'source' => 'restock', 'recorded_by' => $operators[$row['operator']] ?? null, 'recorded_at' => $at]);
                    $rep->items()->create([
                        'machine_slot_id' => $slot->id, 'product_id' => $slot->product_id,
                        'qty_before' => $before, 'qty_added' => $slot->capacity - $before, 'qty_after' => $slot->capacity,
                    ]);
                }
            }
        });
    }
}
