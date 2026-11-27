<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GroupeCommande extends Model
{
    protected $table = 'groupes_commandes';
    protected $guarded = [];
    protected $casts = ['transmise_at' => 'datetime', 'terminee_at' => 'datetime'];

    public function tableSalle()
    {
        return $this->belongsTo(TableSalle::class);
    }

    public function commandes()
    {
        return $this->hasMany(Commande::class, 'groupe_commande_id')->orderBy('id');
    }
}
