<?php
namespace App\Http\Controllers\Operation;
use App\Domain\Loyalty\Consent;
use App\Domain\Loyalty\LoyaltyLedger;
use App\Domain\Operations\Audit;
use App\Models\Customer;
use App\Models\LoyaltyAccount;
use App\Models\Reward;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
class LoyaltyController {
 public function index():View{
  return view('operation.loyalty',[
   'customers'=>Customer::with(['loyaltyAccount'=>fn($q)=>$q->withSum('transactions as balance_units','units')])->latest()->paginate(30),
   'rewards'=>Reward::orderBy('cost_units')->get(),
   'consentText'=>Consent::TEXT,
  ]);
 }
 public function customer(Request $r,Audit $audit):RedirectResponse{
  $d=$r->validate([
   'name'=>'required|string|max:120',
   'phone'=>['nullable','required_without:email','string','max:40',Rule::unique('customers','phone')],
   'email'=>['nullable','required_without:phone','email','max:255',Rule::unique('customers','email')],
   'consent'=>'accepted',
  ],['consent.accepted'=>'É necessário o consentimento do cliente.','phone.unique'=>'Já existe um cliente com este telefone.','email.unique'=>'Já existe um cliente com este email.','phone.required_without'=>'Indique o telefone ou o email.','email.required_without'=>'Indique o telefone ou o email.']);
  unset($d['consent']);
  $c=DB::transaction(function()use($d,$r){
   $c=Customer::create($d+['consented_at'=>now(),'consent_version'=>Consent::VERSION,'consent_recorded_by'=>$r->user()->id]);
   $c->loyaltyAccount()->create(['active'=>true]);
   return $c;
  });
  $audit->write('loyalty.customer.created',$c,['consent_version'=>Consent::VERSION],$r);
  return back()->with('status','Cliente criado.');
 }
 public function earn(Request $r,LoyaltyAccount $account,LoyaltyLedger $ledger,Audit $audit):RedirectResponse{
  $d=$r->validate(['units'=>'required|integer|min:1|max:5']);
  $tx=$ledger->earn($account,$d['units'],$r->user()->id,'operator');
  $audit->write('loyalty.earned',$tx,['units'=>$d['units']],$r);
  return back()->with('status','Visita registada.');
 }
 public function redeem(Request $r,LoyaltyAccount $account,LoyaltyLedger $ledger,Audit $audit):RedirectResponse{
  $d=$r->validate(['reward_id'=>'required|exists:rewards,id']);
  [$redemption]=$ledger->redeem($account,Reward::findOrFail($d['reward_id']),$r->user()->id);
  $redemption->forceFill(['status'=>'used','used_at'=>now()])->save(); // handed over at the counter
  $audit->write('loyalty.redeemed',$redemption,['reward_id'=>$d['reward_id']],$r);
  return back()->with('status','Recompensa entregue.');
 }
 public function adjust(Request $r,LoyaltyAccount $account,LoyaltyLedger $ledger,Audit $audit):RedirectResponse{
  $d=$r->validate(['units'=>'required|integer|between:-50,50|not_in:0','reason'=>'required|string|max:120']);
  if($account->balance()+$d['units']<0) return back()->withErrors(['units'=>'O ajuste deixaria o saldo negativo.']);
  $tx=$ledger->adjust($account,$d['units'],$r->user()->id,$d['reason']);
  $audit->write('loyalty.adjusted',$tx,$d,$r);
  return back()->with('status','Saldo corrigido.');
 }
 public function reward(Request $r,Audit $audit):RedirectResponse{
  $d=$r->validate(['name'=>'required|string|max:120','cost_units'=>'required|integer|min:1|max:1000']);
  $reward=Reward::create($d+['active'=>$r->boolean('active')]);
  $audit->write('loyalty.reward.created',$reward,$d,$r);
  return back()->with('status','Recompensa criada.');
 }
 public function toggleReward(Request $r,Reward $reward,Audit $audit):RedirectResponse{
  $reward->update(['active'=>!$reward->active]);
  $audit->write('loyalty.reward.toggled',$reward,['active'=>$reward->active],$r);
  return back()->with('status',$reward->active?'Recompensa ativada.':'Recompensa desativada.');
 }
}
