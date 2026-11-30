<?php

use App\Http\Middleware\EnsureDriverAccess;
use App\Http\Middleware\EnsureStaffAccess;
use App\Livewire\Dashboard;
use App\Livewire\DriverDeliveries;
use App\Livewire\Resources\CategoryManager;
use App\Livewire\Resources\ClientLocationManager;
use App\Livewire\Resources\ClientManager;
use App\Livewire\Resources\DispatchManager;
use App\Livewire\Resources\ItemManager;
use App\Livewire\Resources\KitManager;
use App\Livewire\Resources\UserManager;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::get('driver/login', function (Request $request): View|RedirectResponse {
    $user = $request->user();

    if ($user instanceof User) {
        if ($user->driver()->where('status', 'active')->exists()) {
            return redirect()->route('driver.deliveries');
        }

        return redirect()->route('dashboard');
    }

    $request->session()->put('url.intended', route('driver.deliveries'));

    return view('pages.driver-login');
})->name('driver.login');

Route::get('driver', DriverDeliveries::class)
    ->middleware(EnsureDriverAccess::class)
    ->name('driver.deliveries');

Route::middleware(['auth', EnsureStaffAccess::class, 'verified'])->group(function () {
    Route::get('dashboard', Dashboard::class)->name('dashboard');

    Route::get('categories', CategoryManager::class)->name('categories.index');
    Route::get('items', ItemManager::class)->name('items.index');
    Route::get('kits', KitManager::class)->name('kits.index');

    Route::get('clients', ClientManager::class)->name('clients.index');
    Route::get('clients/create', ClientManager::class)->name('clients.create');
    Route::get('clients/{client}/edit', ClientManager::class)->name('clients.edit');

    Route::get('client-locations', ClientLocationManager::class)->name('client-locations.index');
    Route::get('client-locations/create', ClientLocationManager::class)->name('client-locations.create');
    Route::get('client-locations/{clientLocation}/edit', ClientLocationManager::class)->name('client-locations.edit');

    Route::get('dispatches', DispatchManager::class)->name('dispatches.index');
    Route::get('dispatches/create', DispatchManager::class)->name('dispatches.create');
    Route::get('dispatches/{dispatch}/edit', DispatchManager::class)->name('dispatches.edit');

    Route::get('users', UserManager::class)->name('users.index');
    Route::get('users/create', UserManager::class)->name('users.create');
    Route::get('users/{user}/edit', UserManager::class)->name('users.edit');
});

require __DIR__.'/settings.php';
