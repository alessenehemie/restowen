<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Plat extends Model { protected $table='plats'; protected $guarded=[]; protected $casts=['disponible'=>'boolean']; public function categorie(){return $this->belongsTo(Categorie::class);} public function allergenes(){return $this->belongsToMany(Allergene::class,'allergene_plat');} public function ingredients(){return $this->belongsToMany(Ingredient::class,'recettes')->withPivot('quantite_utilisee');} }
