<?php

use App\Http\Controllers\Admin\AdminCategoriasController;
use App\Http\Controllers\Admin\AdminPeticionesController;
use App\Http\Controllers\Admin\AdminUsersController;
use App\Http\Controllers\PeticioneController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('pages.home');
})->name('pages.home');



Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});




Route::get('/users/firmas', [UserController::class, 'peticionesFirmadas'])->name('users.firmas')->middleware('auth');

Route::controller(PeticioneController::class)->group(function () {
    // Públicas
    Route::get('peticiones/index', 'index')->name('peticiones.index');
    Route::get('peticiones/{id}', 'show')->name('peticiones.show');

    // Requieren sesión iniciada
    Route::middleware('auth')->group(function () {
        Route::get('mispeticiones', 'listMine')->name('peticiones.mine');
        Route::get('peticion/add', 'create')->name('peticiones.create');
        Route::post('peticion', 'store')->name('peticiones.store');
        Route::delete('peticiones/{id}', 'destroy')->name('peticiones.delete');
        Route::put('peticiones/{id}', 'update')->name('peticiones.update');
        Route::post('peticiones/firmar/{id}', 'firmar')->name('peticiones.firmar');
        Route::get('peticiones/edit/{id}', 'edit')->name('peticiones.edit');
    });
});


Route::controller(UserController::class)->group(function(){
    Route::get('/users','index');
    Route::post('/user','register');
    Route::get('/user/{user}','show');
    Route::get('/user/{user}/peticiones','listPeticiones');
});




Route::middleware('admin')->controller(AdminPeticionesController::class)->group(function () {
    Route::get('admin', 'index')->name('admin.home');
    Route::get('admin/peticiones/index', 'index')->name('admin.peticiones.index');
    Route::get('admin/peticion/add', 'create')->name('admin.peticiones.create');
    Route::get('admin/peticiones/edit/{id}', 'edit')->name('admin.peticiones.edit');
    Route::get('admin/peticiones/{id}', 'show')->name('admin.peticiones.show');
    Route::post('admin/peticiones', 'store')->name('admin.peticiones.store');
    Route::put('admin/peticiones/estado/{id}', 'cambiarEstado')->name('admin.peticiones.estado');
    Route::put('admin/peticiones/{id}', 'update')->name('admin.peticiones.update');
    Route::delete('admin/peticiones/{id}', 'destroy')->name('admin.peticiones.delete');
});

Route::middleware('admin')->controller(AdminCategoriasController::class)->group(function () {
    Route::get('admin/categorias/index', 'index')->name('admin.categorias.index');
    Route::get('admin/categorias/add', 'create')->name('admin.categorias.create');
    Route::get('admin/categorias/edit/{id}', 'edit')->name('admin.categorias.edit');
    Route::post('admin/categorias', 'store')->name('admin.categorias.store');
    Route::put('admin/categorias/{id}', 'update')->name('admin.categorias.update');
    Route::delete('admin/categorias/{id}', 'delete')->name('admin.categorias.delete');
});

Route::middleware('admin')->controller(AdminUsersController::class)->group(function () {
    Route::get('admin/users/index', 'index')->name('admin.users.index');
    Route::get('admin/users/add', 'create')->name('admin.users.create');
    Route::get('admin/users/edit/{id}', 'edit')->name('admin.users.edit');
    Route::post('admin/users', 'store')->name('admin.users.store');
    Route::put('admin/users/{id}', 'update')->name('admin.users.update');
    Route::delete('admin/users/{id}', 'delete')->name('admin.users.delete');
});


require __DIR__.'/auth.php';
