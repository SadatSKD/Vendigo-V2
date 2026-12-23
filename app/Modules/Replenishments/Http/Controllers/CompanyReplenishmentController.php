<?php

namespace App\Modules\Replenishments\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Replenishment;
use Illuminate\Http\Request;

class CompanyReplenishmentController extends Controller
{
    public function index(Request $request)
    {
        $f = $request->validate(['machine' => ['nullable', 'string', 'max:100'], 'person' => ['nullable', 'string', 'max:100'], 'from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        $visits = Replenishment::with(['machine:id,code,name', 'operator:id,name', 'items.slot', 'items.product'])->withCount('items')->withSum('items as units_added', 'qty_added')->when($f['machine'] ?? null, fn ($q, $v) => $q->whereHas('machine', fn ($m) => $m->where('code', 'like', "%$v%")->orWhere('name', 'like', "%$v%")))->when($f['person'] ?? null, fn ($q, $v) => $q->whereHas('operator', fn ($u) => $u->where('name', 'like', "%$v%")))->when($f['from'] ?? null, fn ($q, $v) => $q->whereDate('performed_at', '>=', $v))->when($f['to'] ?? null, fn ($q, $v) => $q->whereDate('performed_at', '<=', $v))->latest('performed_at')->paginate(15)->withQueryString();

        return view('modules.replenishments.company-replenishments-index', compact('visits'));
    }

    public function show(Replenishment $replenishment)
    {
        $replenishment->load(['machine', 'operator', 'items.slot', 'items.product']);

        return view('modules.replenishments.show', compact('replenishment'));
    }

    public function csv(Request $request)
    {
        $f = $request->validate(['machine' => ['nullable', 'string'], 'person' => ['nullable', 'string'], 'from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        $rows = $this->query($f)->with(['machine', 'operator', 'items.slot', 'items.product'])->get();
        $name = 'replenishments-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $o = fopen('php://output', 'w');
            fputcsv($o, ['Date', 'Machine', 'Operator', 'Slot', 'Product', 'Qty before', 'Qty added', 'Qty after']);
            foreach ($rows as $v) {
                foreach ($v->items as $i) {
                    fputcsv($o, [$v->performed_at, $v->machine?->code, $v->operator?->name, $i->slot?->slot_code, $i->product?->name, $i->qty_before, $i->qty_added, $i->qty_after]);
                }
            }fclose($o);
        }, $name);
    }

    private function query($f)
    {
        return Replenishment::query()->when($f['machine'] ?? null, fn ($q, $v) => $q->whereHas('machine', fn ($m) => $m->where('code', 'like', "%$v%")->orWhere('name', 'like', "%$v%")))->when($f['person'] ?? null, fn ($q, $v) => $q->whereHas('operator', fn ($u) => $u->where('name', 'like', "%$v%")))->when($f['from'] ?? null, fn ($q, $v) => $q->whereDate('performed_at', '>=', $v))->when($f['to'] ?? null, fn ($q, $v) => $q->whereDate('performed_at', '<=', $v));
    }
}
