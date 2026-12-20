<?php
namespace App\Modules\Catalog\Http\Controllers;
use App\Http\Controllers\Controller;
use App\Models\Machine;
use App\Models\MachineSlot;
use App\Models\Product;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class CompanySlotController extends Controller
{
    public function index(Machine $machine)
    {
        $this->authorize('view', $machine);
        return view('modules.catalog.company-slots-index', ['machine'=>$machine, 'slots'=>$machine->slots()->with('product')->orderBy('slot_code')->get(), 'products'=>Product::orderBy('name')->get(['id','name','is_active'])]);
    }
    public function store(Request $request, Machine $machine, AuditLogger $audit)
    {
        $this->authorize('view', $machine);
        $data=$request->validate(['slot_code'=>['required','string','max:10',Rule::unique('machine_slots')->where('machine_id',$machine->id)],'product_id'=>['nullable','integer'],'capacity'=>['required','integer','min:1','max:65535'],'low_stock_threshold'=>['nullable','integer','min:0','max:65535']]);
        $this->validProduct($data['product_id'] ?? null);
        $slot=$machine->slots()->create($data);
        $audit->log('slot.created',$machine,['slot_id'=>$slot->id,'slot_code'=>$slot->slot_code]);
        return back()->with('status','Slot created.');
    }
    public function update(Request $request, Machine $machine, MachineSlot $slot, AuditLogger $audit)
    {
        $this->authorize('view',$machine); abort_unless($slot->machine_id===$machine->id,404);
        $data=$request->validate(['slot_code'=>['required','string','max:10',Rule::unique('machine_slots')->where('machine_id',$machine->id)->ignore($slot->id)],'product_id'=>['nullable','integer'],'capacity'=>['required','integer','min:1','max:65535'],'low_stock_threshold'=>['nullable','integer','min:0','max:65535']]);
        $this->validProduct($data['product_id'] ?? null, $slot);
        $before = null;
        DB::transaction(function () use ($slot, $data, &$before) {
            $locked = MachineSlot::whereKey($slot->id)->lockForUpdate()->firstOrFail();
            if ($data['capacity'] < $locked->current_qty) {
                throw \Illuminate\Validation\ValidationException::withMessages(['capacity' => "Capacity cannot be below current stock ({$locked->current_qty})."]);
            }
            $before = $locked->only(['slot_code','product_id','capacity','low_stock_threshold']);
            $locked->update($data);
        });
        $audit->log('slot.updated',$machine,['before'=>$before,'after'=>$slot->fresh()->only(array_keys($before))]);
        return back()->with('status','Slot updated.');
    }
    private function validProduct($id, ?MachineSlot $slot = null): void
    {
        if ($id===null) return;
        $query = Product::whereKey($id);
        if ($slot && (int) $slot->product_id === (int) $id) { $query->where(fn ($q) => $q->where('is_active', true)->orWhereKey($id)); } else { $query->where('is_active', true); }
        abort_unless($query->exists(),422,'Choose an active product belonging to your company (an existing inactive assignment may be retained).');
    }
}
