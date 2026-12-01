<?php

use App\Livewire\Resources\CategoryManager;
use App\Livewire\Resources\ClientLocationManager;
use App\Livewire\Resources\ClientManager;
use App\Livewire\Resources\DispatchManager;
use App\Livewire\Resources\ItemManager;
use App\Livewire\Resources\KitManager;
use App\Livewire\Resources\UserManager;
use App\Models\Category;
use App\Models\Client;
use App\Models\ClientLocation;
use App\Models\Dispatch;
use App\Models\Driver;
use App\Models\Item;
use App\Models\Kit;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

it('requires authentication for resource routes', function () {
    auth()->logout();

    $this->get(route('categories.index'))
        ->assertRedirectToRoute('login');
});

it('renders each resource index for verified users', function () {
    foreach ([
        'categories.index',
        'items.index',
        'kits.index',
        'clients.index',
        'client-locations.index',
        'dispatches.index',
        'users.index',
    ] as $route) {
        $this->get(route($route))->assertOk();
    }
});

it('seeds a verified local user with a usable password and no duplicate on rerun', function () {
    $this->seed(UserSeeder::class);
    $this->seed(UserSeeder::class);

    $user = User::query()->where('email', 'admin@audiotrack.com')->firstOrFail();

    expect($user->name)->toBe('Local Admin')
        ->and($user->email_verified_at)->not->toBeNull()
        ->and(Hash::check('admin', $user->password))->toBeTrue();

    $this->assertDatabaseCount('users', 2);
});

it('renders dedicated create and edit routes for page-based resources', function () {
    $client = Client::factory()->create();
    $location = ClientLocation::factory()->create();
    $dispatch = Dispatch::factory()->create();
    $user = User::factory()->create();

    $this->get(route('clients.create'))->assertOk()->assertSee('Create client');
    $this->get(route('clients.edit', $client))->assertOk()->assertSee('Edit client');
    $this->get(route('client-locations.create'))->assertOk()->assertSee('Create client location');
    $this->get(route('client-locations.edit', $location))->assertOk()->assertSee('Edit client location');
    $this->get(route('dispatches.create'))->assertOk()->assertSee('Create dispatch');
    $this->get(route('dispatches.edit', $dispatch))->assertOk()->assertSee('Edit dispatch');
    $this->get(route('users.create'))->assertOk()->assertSee('Create user');
    $this->get(route('users.edit', $user))->assertOk()->assertSee('Edit user');
});

it('creates categories and rejects missing names', function () {
    Livewire::test(CategoryManager::class)
        ->call('openCreate')
        ->set('form.name', 'Audio')
        ->set('form.description', 'Audio equipment')
        ->call('save');

    $this->assertDatabaseHas('item_categories', [
        'name' => 'Audio',
        'description' => 'Audio equipment',
    ]);

    Livewire::test(CategoryManager::class)
        ->call('openCreate')
        ->set('form.name', '')
        ->call('save')
        ->assertHasErrors(['form.name' => 'required']);
});

it('paginates category listings ten records at a time', function () {
    foreach (range(1, 11) as $number) {
        Category::factory()->create([
            'name' => sprintf('Pagination category %02d', $number),
        ]);
    }

    $categories = Livewire::test(CategoryManager::class)
        ->assertSee('Showing 1 to 10 of 11 categories')
        ->assertSee('Pagination category 01')
        ->assertDontSee('Pagination category 11');

    $categories->call('nextPage')
        ->assertSee('Showing 11 to 11 of 11 categories')
        ->assertSee('Pagination category 11')
        ->assertDontSee('Pagination category 01');
});

it('escapes user-provided category text in the resource table', function () {
    Category::factory()->create([
        'name' => '<script>alert(1)</script>',
        'description' => '<img src=x onerror=alert(1)>',
    ]);

    Livewire::test(CategoryManager::class)
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('<img src=x onerror=alert(1)>', false);
});

it('creates items with category and kit relationships and enforces unique SKU', function () {
    $category = Category::factory()->create();
    $kit = Kit::factory()->create();

    Livewire::test(ItemManager::class)
        ->set('form.kit_id', $kit->id)
        ->set('form.sku', 'SKU-100')
        ->set('form.serial_number', 'SN-100')
        ->set('form.name', 'Wireless microphone')
        ->set('form.category_id', $category->id)
        ->call('save');

    $this->assertDatabaseHas('items', [
        'sku' => 'SKU-100',
        'serial_number' => 'SN-100',
        'kit_id' => $kit->id,
        'category_id' => $category->id,
    ]);

    Livewire::test(ItemManager::class)
        ->set('form.kit_id', '')
        ->set('form.sku', 'SKU-100')
        ->set('form.name', 'Duplicate SKU')
        ->set('form.category_id', $category->id)
        ->call('save')
        ->assertHasErrors(['form.sku' => 'unique']);
});

it('paginates item listings ten records at a time', function () {
    $category = Category::factory()->create();

    foreach (range(1, 11) as $number) {
        Item::factory()
            ->for($category)
            ->create([
                'name' => sprintf('Pagination item %02d', $number),
                'sku' => sprintf('PAGE-%02d', $number),
            ]);
    }

    $items = Livewire::test(ItemManager::class)
        ->assertSee('Showing 1 to 10 of 11 items')
        ->assertSee('Pagination item 01')
        ->assertDontSee('Pagination item 11');

    $items->call('nextPage')
        ->assertSee('Showing 11 to 11 of 11 items')
        ->assertSee('Pagination item 11')
        ->assertDontSee('Pagination item 01');
});

it('creates kits with an allowed status and rejects duplicate kit numbers', function () {
    Kit::factory()->create(['kit_number' => 'KIT-100']);

    Livewire::test(KitManager::class)
        ->set('form.kit_number', 'KIT-100')
        ->set('form.status', 'available')
        ->call('save')
        ->assertHasErrors(['form.kit_number' => 'unique']);

    Livewire::test(KitManager::class)
        ->set('form.kit_number', 'KIT-200')
        ->set('form.status', 'not-a-status')
        ->call('save')
        ->assertHasErrors(['form.status' => 'in']);

    Livewire::test(KitManager::class)
        ->set('form.kit_number', 'KIT-300')
        ->set('form.status', 'staged')
        ->call('save');

    $this->assertDatabaseHas('kits', ['kit_number' => 'KIT-300', 'status' => 'staged']);
});

it('paginates kit listings ten records at a time', function () {
    foreach (range(1, 11) as $number) {
        Kit::factory()->create([
            'kit_number' => sprintf('PAGE-KIT-%02d', $number),
            'status' => 'available',
        ]);
    }

    $kits = Livewire::test(KitManager::class)
        ->assertSee('Showing 1 to 10 of 11 kits')
        ->assertSee('PAGE-KIT-01')
        ->assertDontSee('PAGE-KIT-11');

    $kits->call('nextPage')
        ->assertSee('Showing 11 to 11 of 11 kits')
        ->assertSee('PAGE-KIT-11')
        ->assertDontSee('PAGE-KIT-01');
});

it('creates clients and validates optional email addresses', function () {
    Livewire::test(ClientManager::class)
        ->set('form.name', 'Northwind')
        ->set('form.primary_contact_name', 'Alex Morgan')
        ->set('form.email', 'alex@example.test')
        ->call('save');

    $this->assertDatabaseHas('clients', [
        'name' => 'Northwind',
        'primary_contact_name' => 'Alex Morgan',
        'email' => 'alex@example.test',
    ]);

    Livewire::test(ClientManager::class)
        ->set('form.name', 'Invalid client')
        ->set('form.email', 'not-an-email')
        ->call('save')
        ->assertHasErrors(['form.email' => 'email']);
});

it('generates distinct travel company names for clients', function () {
    $clients = Client::factory()->count(5)->create();

    expect($clients->pluck('name')->unique())->toHaveCount(5);
});

it('paginates client listings ten records at a time', function () {
    foreach (range(1, 11) as $number) {
        Client::factory()->create([
            'name' => sprintf('Pagination client %02d', $number),
        ]);
    }

    $clients = Livewire::test(ClientManager::class)
        ->assertSee('Showing 1 to 10 of 11 clients')
        ->assertSee('Pagination client 01')
        ->assertDontSee('Pagination client 11');

    $clients->call('nextPage')
        ->assertSee('Showing 11 to 11 of 11 clients')
        ->assertSee('Pagination client 11')
        ->assertDontSee('Pagination client 01');
});

it('creates client locations only for existing clients', function () {
    $client = Client::factory()->create();

    Livewire::test(ClientLocationManager::class)
        ->set('form.client_id', $client->id)
        ->set('form.title', 'Main office')
        ->set('form.address', '100 Main Street')
        ->call('save');

    $this->assertDatabaseHas('client_locations', [
        'client_id' => $client->id,
        'title' => 'Main office',
    ]);

    Livewire::test(ClientLocationManager::class)
        ->set('form.client_id', 999999)
        ->set('form.title', 'Unknown client location')
        ->set('form.address', '200 Main Street')
        ->call('save')
        ->assertHasErrors(['form.client_id' => 'exists']);
});

it('generates unique landmark titles for each client location', function () {
    $client = Client::factory()->create();

    $locations = ClientLocation::factory()
        ->count(2)
        ->for($client)
        ->create();

    expect($locations->pluck('client_id')->unique()->all())->toBe([$client->id])
        ->and($locations->pluck('title')->unique())->toHaveCount(2);
});

it('applies client filters together with the location search', function () {
    $selectedClient = Client::factory()->create(['name' => 'Selected Client']);
    $otherClient = Client::factory()->create(['name' => 'Needle Client']);
    ClientLocation::factory()->for($selectedClient)->create(['title' => 'Warehouse']);
    ClientLocation::factory()->for($otherClient)->create(['title' => 'Office']);

    Livewire::test(ClientLocationManager::class)
        ->set('clientFilter', (string) $selectedClient->id)
        ->set('search', 'Needle')
        ->assertSee('No client locations found.')
        ->assertDontSee('Office');
});

it('paginates client location listings ten records at a time', function () {
    $client = Client::factory()->create();

    foreach (range(1, 11) as $number) {
        ClientLocation::factory()
            ->for($client)
            ->create([
                'title' => sprintf('Pagination location %02d', $number),
            ]);
    }

    $locations = Livewire::test(ClientLocationManager::class)
        ->assertSee('Showing 1 to 10 of 11 locations')
        ->assertSee('Pagination location 01')
        ->assertDontSee('Pagination location 11');

    $locations->call('nextPage')
        ->assertSee('Showing 11 to 11 of 11 locations')
        ->assertSee('Pagination location 11')
        ->assertDontSee('Pagination location 01');
});

it('creates dispatches and rejects negative queue positions', function () {
    $driver = Driver::factory()->create();
    $location = ClientLocation::factory()->create();
    $kit = Kit::factory()->create();

    Livewire::test(DispatchManager::class)
        ->set('form.driver_id', $driver->id)
        ->set('form.client_location_id', $location->id)
        ->set('form.kit_id', $kit->id)
        ->set('form.status', 'staged')
        ->set('form.queue_position', 3)
        ->set('form.delivery_datetime', '2026-11-30T12:30')
        ->call('save');

    $dispatch = Dispatch::query()->firstOrFail();
    expect($dispatch->token)->toHaveLength(64);
    $this->assertDatabaseHas('dispatches', [
        'driver_id' => $driver->id,
        'client_location_id' => $location->id,
        'kit_id' => $kit->id,
        'queue_position' => 3,
    ]);

    Livewire::test(DispatchManager::class)
        ->set('form.driver_id', $driver->id)
        ->set('form.client_location_id', $location->id)
        ->set('form.kit_id', $kit->id)
        ->set('form.status', 'staged')
        ->set('form.queue_position', -1)
        ->call('save')
        ->assertHasErrors(['form.queue_position' => 'min']);
});

it('applies dispatch status filters to every search match', function () {
    Dispatch::factory()->create(['status' => 'delivered']);

    Livewire::test(DispatchManager::class)
        ->set('statusFilter', 'staged')
        ->set('search', 'delivered')
        ->assertSee('No dispatches found.');
});

it('records dispatch status changes made in the management page', function () {
    $dispatch = Dispatch::factory()->create(['status' => 'staged']);

    Livewire::test(DispatchManager::class)
        ->set('recordId', $dispatch->id)
        ->set('form.driver_id', $dispatch->driver_id)
        ->set('form.client_location_id', $dispatch->client_location_id)
        ->set('form.kit_id', $dispatch->kit_id)
        ->set('form.status', 'delivered')
        ->set('form.queue_position', $dispatch->queue_position)
        ->set('form.delivery_datetime', '')
        ->call('save')
        ->assertRedirect(route('dispatches.index'));

    $this->assertDatabaseHas('dispatch_status_histories', [
        'dispatch_id' => $dispatch->id,
        'previous_status' => 'staged',
        'new_status' => 'delivered',
        'changed_by_user_id' => auth()->id(),
    ]);
});

it('paginates dispatch listings ten records at a time', function () {
    $driver = Driver::factory()->create();
    $location = ClientLocation::factory()->create();

    foreach (range(1, 11) as $number) {
        $kit = Kit::factory()->create([
            'kit_number' => sprintf('PAGE-DISPATCH-%02d', $number),
        ]);

        Dispatch::factory()
            ->for($driver)
            ->for($location, 'clientLocation')
            ->for($kit)
            ->create(['queue_position' => $number]);
    }

    $dispatches = Livewire::test(DispatchManager::class)
        ->assertSee('Showing 1 to 10 of 11 dispatches')
        ->assertSee('PAGE-DISPATCH-01')
        ->assertDontSee('PAGE-DISPATCH-11');

    $dispatches->call('nextPage')
        ->assertSee('Showing 11 to 11 of 11 dispatches')
        ->assertSee('PAGE-DISPATCH-11')
        ->assertDontSee('PAGE-DISPATCH-01');
});

it('paginates user listings ten records at a time', function () {
    foreach (range(1, 11) as $number) {
        User::factory()->create([
            'name' => sprintf('Pagination user %02d', $number),
        ]);
    }

    $users = Livewire::test(UserManager::class)
        ->set('search', 'Pagination user')
        ->assertSee('Showing 1 to 10 of 11 users')
        ->assertSee('Pagination user 01')
        ->assertDontSee('Pagination user 11');

    $users->call('nextPage')
        ->assertSee('Showing 11 to 11 of 11 users')
        ->assertSee('Pagination user 11')
        ->assertDontSee('Pagination user 01');
});

it('creates users with hashed passwords and restores a soft-deleted driver profile', function () {
    Livewire::test(UserManager::class)
        ->set('form.name', 'Jordan Driver')
        ->set('form.email', 'jordan@example.test')
        ->set('form.password', 'driver-password')
        ->set('form.is_driver', true)
        ->call('save');

    $user = User::query()->where('email', 'jordan@example.test')->firstOrFail();
    $driver = Driver::query()->where('user_id', $user->id)->firstOrFail();

    expect(Hash::check('driver-password', $user->password))->toBeTrue();

    Livewire::test(UserManager::class, ['user' => $user])
        ->set('form.is_driver', false)
        ->call('save');

    $this->assertSoftDeleted('drivers', ['id' => $driver->id]);

    Livewire::test(UserManager::class, ['user' => $user->fresh()])
        ->set('form.is_driver', true)
        ->call('save');

    $this->assertDatabaseHas('drivers', [
        'id' => $driver->id,
        'user_id' => $user->id,
        'deleted_at' => null,
    ]);
});
