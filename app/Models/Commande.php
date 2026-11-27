<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Commande extends Model { protected $table='commandes'; protected $guarded=[]; public function tableSalle(){return $this->belongsTo(TableSalle::class);} public function groupeCommande(){return $this->belongsTo(GroupeCommande::class,'groupe_commande_id');} public function lignes(){return $this->hasMany(LigneCommande::class);} public function historique(){return $this->hasMany(HistoriqueStatut::class)->orderBy('created_at');} public function paiements(){return $this->hasMany(Paiement::class);} public function ticket(){return $this->hasOne(Ticket::class);} }
