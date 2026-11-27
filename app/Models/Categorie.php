<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Categorie extends Model { protected $table='categories'; protected $guarded=[]; public function plats(){return $this->hasMany(Plat::class);} }
