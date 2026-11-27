<?php

use App\Http\Controllers\AccueilController;
use App\Http\Controllers\EspaceController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AccueilController::class, 'index'])->name('home');
Route::get('/menu', [AccueilController::class, 'menu'])->name('menu');
Route::get('/table/{jeton}', [AccueilController::class, 'table'])->name('table.menu');
Route::post('/panier/{plat}', [AccueilController::class, 'addToCart'])->name('cart.add');
Route::get('/panier', [AccueilController::class, 'cart'])->name('cart');
Route::delete('/panier/{plat}', [AccueilController::class, 'removeFromCart'])->name('cart.remove');
Route::post('/commande', [AccueilController::class, 'placeOrder'])->name('order.store')->middleware('throttle:10,1');
Route::get('/suivi/{code}', [AccueilController::class, 'tracking'])->name('suivi');
Route::get('/suivi/{code}/fragment', [AccueilController::class, 'trackingFragment'])->name('suivi.fragment');
Route::post('/suivi/{code}/annuler', [AccueilController::class, 'cancel'])->name('order.cancel');
Route::post('/table/{jeton}/appel', [AccueilController::class, 'callServer'])->name('table.call')->middleware('throttle:5,1');

Route::middleware(['auth','active'])->group(function () {
    Route::get('/dashboard', fn () => redirect()->route(auth()->user()->hasRole('admin') ? 'admin.dashboard' : (auth()->user()->hasRole('cuisinier') ? 'cuisine.commandes' : 'salle.commandes')))->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth','active','role:serveur|admin'])->prefix('salle')->name('salle.')->group(function () {
    Route::get('/commandes', [EspaceController::class,'salle'])->name('commandes');
    Route::patch('/commandes/{commande}/{action}', [EspaceController::class,'transition'])->whereIn('action',['valider','refuser','servir'])->name('transition');
    Route::patch('/commandes/{commande}/transmettre', [EspaceController::class,'transmit'])->name('transmettre');
    Route::post('/commandes/{commande}/paiements', [EspaceController::class,'pay'])->name('paiement');
    Route::get('/tickets/{ticket}', [EspaceController::class,'ticket'])->name('ticket');
    Route::patch('/appels/{appel}/traiter', [EspaceController::class,'closeCall'])->name('appels.close');
});
Route::middleware(['auth','active','role:cuisinier|admin'])->prefix('cuisine')->name('cuisine.')->group(function () {
    Route::get('/commandes', [EspaceController::class,'cuisine'])->name('commandes');
    Route::patch('/groupes/{groupe}/{action}', [EspaceController::class,'kitchenTransition'])->whereIn('action',['en-cours','prete'])->name('groupes.transition');
});
Route::middleware(['auth','active','role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [EspaceController::class,'dashboard'])->name('dashboard');
    Route::get('/menu', [AdminController::class,'menu'])->name('menu');
    Route::post('/categories', [AdminController::class,'category'])->name('categories.store');
    Route::post('/plats', [AdminController::class,'dish'])->name('plats.store');
    Route::patch('/plats/{plat}/disponibilite', [AdminController::class,'toggleDish'])->name('plats.toggle');
    Route::get('/tables', [AdminController::class,'tables'])->name('tables');
    Route::post('/tables', [AdminController::class,'createTable'])->name('tables.store');
    Route::get('/tables/{table}/qr', [AdminController::class,'qr'])->name('tables.qr');
    Route::get('/qr/impression', fn()=>view('admin.qr-print',['tables'=>\App\Models\TableSalle::where('actif',true)->orderBy('numero')->get()]))->name('qr.print');
    Route::get('/employes', [AdminController::class,'employees'])->name('employees');
    Route::post('/employes', [AdminController::class,'createEmployee'])->name('employees.store');
    Route::patch('/employes/{user}/actif', [AdminController::class,'toggleEmployee'])->name('employees.toggle');
    Route::get('/stocks', [AdminController::class,'inventory'])->name('inventory');
    Route::post('/ingredients', [AdminController::class,'createIngredient'])->name('ingredients.store');
    Route::post('/ingredients/{ingredient}/mouvements', [AdminController::class,'movement'])->name('inventory.movement');
    Route::post('/recettes', [AdminController::class,'recipe'])->name('recipes.store');
    Route::get('/journal', [AdminController::class,'auditTrail'])->name('audit');
    Route::get('/parametres', [AdminController::class,'settings'])->name('settings');
    Route::put('/parametres', [AdminController::class,'updateSettings'])->name('settings.update');
    Route::get('/paiements', [AdminController::class,'payments'])->name('payments');
    Route::patch('/paiements/{paiement}/annuler', [AdminController::class,'cancelPayment'])->name('payments.cancel');
    Route::patch('/plats/{plat}/prix', [AdminController::class,'updatePrice'])->name('plats.price');
});

require __DIR__.'/auth.php';
