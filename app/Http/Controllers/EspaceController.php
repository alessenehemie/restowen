<?php
namespace App\Http\Controllers;
use App\Models\Commande;
use App\Models\GroupeCommande;
use App\Models\Ingredient;
use App\Models\TableSalle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EspaceController extends Controller
{
    public function dashboard() { return view('admin.dashboard',['todaySales'=>DB::table('commandes')->where('statut','payee')->whereDate('updated_at',today())->sum('total'),'orders'=>Commande::whereDate('created_at',today())->count(),'pending'=>Commande::whereIn('statut',['recue','validee','en_cours','prete'])->count(),'lowStock'=>Ingredient::whereColumn('quantite_stock','<=','seuil_min')->count(),'tables'=>TableSalle::withCount(['commandes as ouvertes_count'=>fn($q)=>$q->whereNotIn('statut',['payee','refusee','annulee'])])->get()]); }
    public function salle() {
        $orders=Commande::with(['lignes.plat','tableSalle','groupeCommande.commandes'])
            ->whereIn('statut',['recue','validee','en_cours','prete','servie'])->latest()->paginate(20);
        $shownGroupButtons=[];
        foreach($orders as $order){
            $order->show_group_transmit=false;
            if($order->statut!=='validee' || $order->transmise_at) continue;
            if(!$order->groupe_commande_id){$order->show_group_transmit=true;continue;}
            if($order->groupeCommande?->statut==='ouvert' && !isset($shownGroupButtons[$order->groupe_commande_id])){
                $order->show_group_transmit=true;
                $shownGroupButtons[$order->groupe_commande_id]=true;
            }
        }
        return view('staff.orders',['title'=>'Salle','calls'=>DB::table('appels_serveur')->join('tables_salle','tables_salle.id','=','appels_serveur.table_salle_id')->whereNull('appels_serveur.traite_at')->select('appels_serveur.*','tables_salle.numero')->orderBy('appels_serveur.created_at')->get(),'orders'=>$orders,'mode'=>'salle']);
    }
    public function cuisine() {
        $groups=GroupeCommande::with(['tableSalle','commandes'=>fn($q)=>$q->with('lignes.plat')->whereNotIn('statut',['payee','refusee','annulee'])])
            ->where('statut','transmis')->whereHas('commandes',fn($q)=>$q->whereIn('statut',['validee','en_cours']))
            ->orderBy('transmise_at')->paginate(20);
        return view('staff.kitchen',['title'=>'Cuisine','groups'=>$groups]);
    }
    public function transition(Request $request, Commande $commande, string $action) {
        $map=['valider'=>'validee','refuser'=>'refusee','servir'=>'servie']; abort_unless(isset($map[$action]),404);
        $data=$request->validate(['motif'=>[$action==='refuser'?'required':'nullable','string','max:255']]);
        if($action==='transmettre') { abort_unless($commande->statut==='validee',409); $commande->update(['transmise_at'=>now()]); return back()->with('success','Commande transmise à la cuisine.'); }
        app(\App\Services\CommandeService::class)->transition($commande,$map[$action],$request->user()->id,$data['motif']??null);
        return back()->with('success','Statut de la commande mis à jour.');
    }
    public function pay(Request $request, Commande $commande) {
        $data=$request->validate(['moyen'=>'required|in:especes,carte,mobile_money','montant'=>'required|integer|min:1']);
        DB::transaction(function() use($request,$commande,$data){
            $order=Commande::lockForUpdate()->findOrFail($commande->id); abort_unless($order->statut==='servie',409);
            $paid=$order->paiements()->where('annule',false)->sum('montant'); if($paid+$data['montant']>$order->total) throw ValidationException::withMessages(['montant'=>'Le paiement dépasse le montant restant.']);
            $order->paiements()->create(['moyen'=>$data['moyen'],'montant'=>$data['montant'],'encaisse_par'=>$request->user()->id]);
            if($paid+$data['montant']===$order->total) {
                if (!$order->ticket()->exists()) {
                    DB::table('compteurs')->insertOrIgnore(['cle'=>'ticket','valeur'=>0,'created_at'=>now(),'updated_at'=>now()]);
                    $counter=DB::table('compteurs')->where('cle','ticket')->lockForUpdate()->first();
                    $number=$counter->valeur+1; DB::table('compteurs')->where('cle','ticket')->update(['valeur'=>$number,'updated_at'=>now()]);
                    $order->ticket()->create(['numero'=>$number,'emis_par'=>$request->user()->id,'created_at'=>now()]);
                }
                app(\App\Services\CommandeService::class)->transition($order,'payee',$request->user()->id);
            }
        }); return back()->with('success','Paiement enregistré.');
    }
    public function transmit(Commande $commande) {
        if($commande->groupe_commande_id){
            $count=app(\App\Services\CommandeService::class)->transmitGroup($commande->groupeCommande);
            return back()->with('success',"Groupe de {$count} commande(s) transmis à la cuisine.");
        }
        abort_unless($commande->statut==='validee',409);
        $commande->update(['transmise_at'=>now()]);
        return back()->with('success','Commande transmise à la cuisine.');
    }
    public function kitchenTransition(Request $request,GroupeCommande $groupe,string $action){
        $service=app(\App\Services\CommandeService::class);
        if($action==='en-cours') $service->startGroup($groupe,$request->user()->id);
        elseif($action==='prete') $service->markGroupReady($groupe,$request->user()->id);
        else abort(404);
        $message=$action==='prete'?'Toutes les commandes du groupe sont marquées prêtes.':'Préparation démarrée pour le groupe.';
        return back()->with('success',$message);
    }
    public function ticket(\App\Models\Ticket $ticket) { return view('staff.ticket',['ticket'=>$ticket->load(['commande.lignes.plat','commande.tableSalle','commande.paiements'])]); }
    public function closeCall(Request $request,int $appel){DB::table('appels_serveur')->where('id',$appel)->whereNull('traite_at')->update(['traite_at'=>now(),'traite_par'=>$request->user()->id]);return back();}
}
