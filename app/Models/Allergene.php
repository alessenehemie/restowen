<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Allergene extends Model { protected $guarded=[]; public function plats(){return $this->belongsToMany(Plat::class,'allergene_plat');} }
