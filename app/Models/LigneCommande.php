<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class LigneCommande extends Model { protected $table='lignes_commande'; protected $guarded=[]; public function plat(){return $this->belongsTo(Plat::class);} }
