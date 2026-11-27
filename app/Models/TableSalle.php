<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class TableSalle extends Model { protected $table='tables_salle'; protected $guarded=[]; public function commandes(){return $this->hasMany(Commande::class);} public function groupesCommandes(){return $this->hasMany(GroupeCommande::class,'table_salle_id');} }
