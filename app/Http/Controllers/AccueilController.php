<?php
namespace App\Http\Controllers;

use App\Models\Categorie;
use App\Models\Commande;
use App\Models\GroupeCommande;
use App\Models\Plat;
use App\Models\TableSalle;
use Illuminate\Http\Request;

class AccueilController extends Controller
{
    public function index() { return view('home', ['categories'=>Categorie::with(['plats'=>fn($q)=>$q->where('disponible',true)->with('allergenes')])->where('actif',true)->orderBy('ordre_affichage')->get()]); }
    public function menu() { return view('menu', ['categories'=>Categorie::with(['plats'=>fn($q)=>$q->where('disponible',true)->with('allergenes')])->where('actif',true)->orderBy('ordre_affichage')->get(), 'table'=>null]); }
    public function table(string $jeton) {
        $table=TableSalle::where('jeton_qr',$jeton)->where('actif',true)->firstOrFail();
        session(['restowen_table_id'=>$table->id]);
        return view('menu', ['categories'=>Categorie::with(['plats'=>fn($q)=>$q->where('disponible',true)->with('allergenes')])->where('actif',true)->orderBy('ordre_affichage')->get(), 'table'=>$table]);
    }
    public function addToCart(Request $request, Plat $plat) {
        abort_unless($plat->disponible, 404);
        $data=$request->validate(['quantite'=>['nullable','integer','min:1','max:20'],'commentaire'=>['nullable','string','max:200']]);
        $cart=session('restowen_cart',[]); $key=(string)$plat->id; $cart[$key]=['quantite'=>min(20,($cart[$key]['quantite']??0)+($data['quantite']??1)),'commentaire'=>$data['commentaire']??($cart[$key]['commentaire']??'')];
        session(['restowen_cart'=>$cart]); return back()->with('success','Le plat a été ajouté au panier.');
    }
    public function cart() {
        $cart=session('restowen_cart',[]); $plats=Plat::whereIn('id',array_keys($cart))->get()->keyBy('id');
        $lines=[]; $total=0; foreach($cart as $id=>$item) if($plats->has($id)) { $p=$plats[$id]; $subtotal=$p->prix*$item['quantite']; $total+=$subtotal; $lines[]=['plat'=>$p,'quantite'=>$item['quantite'],'commentaire'=>$item['commentaire']??'','subtotal'=>$subtotal]; }
        return view('cart',compact('lines','total'));
    }
    public function removeFromCart(string $plat) { $cart=session('restowen_cart',[]); unset($cart[$plat]); session(['restowen_cart'=>$cart]); return back(); }
    public function placeOrder(Request $request) {
        $data=$request->validate(['nom_client'=>'required|string|max:80','prenom_client'=>'required|string|max:80']);
        $cart=session('restowen_cart',[]); abort_if(!$cart, back()->withErrors(['panier'=>'Votre panier est vide.']));
        $tableId=session('restowen_table_id'); abort_if(!$tableId, redirect()->route('menu')->withErrors(['table'=>'Scannez le QR code de votre table avant de commander.']));
        $order=\Illuminate\Support\Facades\DB::transaction(function() use($cart,$data,$tableId){
            $table=TableSalle::query()->whereKey($tableId)->where('actif',true)->lockForUpdate()->firstOrFail();
            $group=GroupeCommande::query()->where('table_salle_id',$table->id)->where('statut','ouvert')->orderByDesc('id')->lockForUpdate()->first();
            if(!$group) $group=GroupeCommande::create(['table_salle_id'=>$table->id,'statut'=>'ouvert']);
            $plats=Plat::whereIn('id',array_keys($cart))->where('disponible',true)->lockForUpdate()->get()->keyBy('id');
            if($plats->count()!==count($cart)) throw \Illuminate\Validation\ValidationException::withMessages(['panier'=>'Un plat est devenu indisponible. Actualisez le menu.']);
            $total=0; foreach($cart as $id=>$item) $total+=$plats[$id]->prix*$item['quantite'];
            $order=Commande::create(['table_salle_id'=>$tableId,'groupe_commande_id'=>$group->id,'nom_client'=>$data['nom_client'],'prenom_client'=>$data['prenom_client'],'code_suivi'=>bin2hex(random_bytes(16)),'statut'=>'recue','total'=>$total]);
            foreach($cart as $id=>$item) $order->lignes()->create(['plat_id'=>$id,'quantite'=>$item['quantite'],'prix_unitaire'=>$plats[$id]->prix,'commentaire'=>$item['commentaire']??null]);
            \App\Models\HistoriqueStatut::create(['commande_id'=>$order->id,'statut'=>'recue','created_at'=>now()]); return $order;
        });
        session()->forget('restowen_cart'); return redirect()->route('suivi',$order->code_suivi);
    }
    public function tracking(string $code) { $order=Commande::with(['lignes.plat','historique','tableSalle','groupeCommande'])->where('code_suivi',$code)->firstOrFail(); return view('tracking',compact('order')); }
    public function trackingFragment(string $code) { $order=\App\Models\Commande::with(['historique','groupeCommande'])->where('code_suivi',$code)->firstOrFail(); return view('tracking-status',compact('order')); }
    public function cancel(string $code) { $order=Commande::with('groupeCommande')->where('code_suivi',$code)->firstOrFail(); abort_unless(in_array($order->statut,['recue','validee'],true),409); abort_if($order->groupeCommande && $order->groupeCommande->statut==='transmis',409,'Le groupe a été transmis en cuisine. Demandez au serveur.'); app(\App\Services\CommandeService::class)->transition($order,'annulee'); return back()->with('success','Commande annulée.'); }
    public function callServer(string $jeton) { $table=TableSalle::where('jeton_qr',$jeton)->where('actif',true)->firstOrFail(); \Illuminate\Support\Facades\DB::table('appels_serveur')->insert(['table_salle_id'=>$table->id,'created_at'=>now(),'updated_at'=>now()]); return back()->with('success','Le serveur a été prévenu.'); }
}
