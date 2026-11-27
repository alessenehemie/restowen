<?php

namespace Database\Seeders;

use App\Models\Categorie;
use App\Models\Allergene;
use App\Models\Plat;
use App\Models\Restaurant;
use App\Models\TableSalle;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['admin', 'serveur', 'cuisinier'] as $role) Role::findOrCreate($role, 'web');
        Restaurant::firstOrCreate(['id'=>1],['nom'=>'Restowen','adresse'=>'Abidjan, Côte d’Ivoire','delai_inactivite_minutes'=>30]);
        $admin = User::firstOrCreate(['email' => 'admin@restowen.local'], [
            'name' => 'Administrateur Restowen', 'prenom' => 'Restowen',
            'password' => Hash::make('Restowen2026!'), 'actif' => true,
        ]);
        $admin->assignRole('admin');

        $catalogue = [
            'Entrées' => [['Avocat crevettes','Avocat frais, crevettes et sauce maison',4500,'breakfast-plate.webp'],['Alloco croustillant','Bananes plantain dorées, sauce piment doux',2500,'crispy-fries.webp']],
            'Plats' => [['Poulet braisé','Poulet mariné aux épices, braisé au feu de bois',6500,'chicken-wings.webp'],['Pasta crémeuse','Pâtes fraîches, crème légère et parmesan',5500,'creamy-pasta.webp'],['Burger maison','Bœuf grillé, cheddar et légumes frais',6000,'beef-tacos.webp']],
            'Desserts' => [['Fondant chocolat','Chocolat noir, cœur fondant et crème vanillée',3000,'chocolate-dessert.webp']],
            'Boissons' => [['Jus de bissap','Infusion d’hibiscus fraîche et légèrement sucrée',1500,'coffee-cup.webp']],
        ];
        $order = 0;
        foreach ($catalogue as $category => $dishes) {
            $model = Categorie::firstOrCreate(['nom' => $category], ['ordre_affichage' => $order++]);
            foreach ($dishes as [$name, $description, $price, $photo]) Plat::firstOrCreate(['nom' => $name], [
                'categorie_id' => $model->id, 'description' => $description, 'prix' => $price,
                'photo' => $photo, 'disponible' => true,
            ]);
        }
        foreach (range(1, 8) as $number) TableSalle::firstOrCreate(['numero' => (string) $number], [
            'capacite' => 4, 'jeton_qr' => bin2hex(random_bytes(24)), 'actif' => true,
        ]);
        foreach (['Gluten','Lait','Œufs','Arachides','Soja','Fruits à coque','Poisson','Crustacés'] as $allergene) Allergene::firstOrCreate(['nom'=>$allergene]);
    }
}
