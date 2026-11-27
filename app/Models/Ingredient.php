<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Ingredient extends Model { protected $guarded=[]; protected $casts=['quantite_stock'=>'decimal:3','seuil_min'=>'decimal:3','date_peremption'=>'date']; public function plats(){return $this->belongsToMany(Plat::class,'recettes')->withPivot('quantite_utilisee');} }
