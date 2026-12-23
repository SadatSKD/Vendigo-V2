<?php

namespace App\Modules\Replenishments\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Replenishment;
use Illuminate\Http\Request;

class OperatorHistoryController extends Controller
{
    public function index(Request $request)
    {
        $f = $request->validate(['machine' => ['nullable', 'string', 'max:100'], 'from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        $visits = Replenishment::with(['machine:id,code,name', 'items.slot', 'items.product'])->withCount('items')->withSum('items as units_added', 'qty_added')->where('operator_id', auth()->id())->when($f['machine'] ?? null, fn ($q, $v) => $q->whereHas('machine', fn ($m) => $m->where('code', 'like', "%$v%")->orWhere('name', 'like', "%$v%")))->when($f['from'] ?? null, fn ($q, $v) => $q->whereDate('performed_at', '>=', $v))->when($f['to'] ?? null, fn ($q, $v) => $q->whereDate('performed_at', '<=', $v))->latest('performed_at')->paginate(15)->withQueryString();

        return view('modules.replenishments.operator-history-index', compact('visits'));
    }

    public function show(Replenishment $replenishment)
    {
        abort_unless($replenishment->operator_id === auth()->id(), 404);
        $replenishment->load(['machine', 'items.slot', 'items.product']);

        return view('modules.replenishments.show', compact('replenishment'));
    }
}
