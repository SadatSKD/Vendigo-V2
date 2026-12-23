<?php
namespace App\Modules\Settings\Http\Controllers;
use App\Http\Controllers\Controller;use App\Services\SettingsService;use App\Services\AuditLogger;use Illuminate\Http\Request;
class AdminSettingsController extends Controller
{
 private const KEYS=['application_fee'=>['Application fee','BDT'],'renewal_fee'=>['Renewal fee','BDT'],'authority_period_days'=>['Authority period','days'],'low_stock_threshold'=>['Default low-stock threshold','units'],'offline_after_hours'=>['Default offline after','hours']];
 public function edit(SettingsService $s){$rows=[];foreach(self::KEYS as $k=>$m)$rows[]=['key'=>$k,'label'=>$m[0],'unit'=>$m[1],'value'=>$s->get($k,null,$k==='authority_period_days'?360:config("vendigo.defaults.$k"))];return view('modules.settings.admin-settings-edit',compact('rows'));}
 public function update(Request $r,SettingsService $s,AuditLogger $audit){$data=$r->validate(['application_fee'=>['required','numeric','min:0','max:99999999'],'renewal_fee'=>['required','numeric','min:0','max:99999999'],'authority_period_days'=>['required','integer','min:1','max:3650'],'low_stock_threshold'=>['required','integer','min:0','max:65535'],'offline_after_hours'=>['required','integer','min:1','max:8760']]);$before=[];foreach($data as $k=>$v){$before[$k]=$s->get($k);$s->set($k,$v);} $audit->log('settings.updated',null,['before'=>$before,'after'=>$data,'scope'=>'platform']);return back()->with('status','Platform settings saved.');}
}
