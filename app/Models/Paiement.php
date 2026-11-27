<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Paiement extends Model { protected $table='paiements'; protected $guarded=[]; protected $casts=['annule'=>'boolean','annule_at'=>'datetime']; public function commande(){return $this->belongsTo(Commande::class);} public function encaisseur(){return $this->belongsTo(User::class,'encaisse_par');} }
