<?php

use App\Livewire\DriverDeliveries;
use App\Models\ClientLocation;
use App\Models\Dispatch;
use App\Models\Driver;
use App\Models\Kit;
use App\Models\User;
use Database\Seeders\DriverSeeder;
use Livewire\Livewire;

test('drivers can sign in through the dedicated login page', function () {
    $user = User::factory()->create([
        'email' => 'driver@example.test',
    ]);
    Driver::factory()->for($user)->create();

    $this->get(route('driver.login'))
        ->assertOk()
        ->assertSee('Driver delivery login')
        ->assertSessionHas('url.intended', route('driver.deliveries'));

    $this->post(route('login.store'), [
        'email' => 'driver@example.test',
        'password' => 'password',
    ])->assertRedirect(route('driver.deliveries'));

    $this->assertAuthenticatedAs($user);
    $this->get(route('driver.deliveries'))->assertOk();
});

test('only active driver profiles may view the driver portal', function () {
    $this->get(route('driver.deliveries'))
        ->assertRedirect(route('driver.login'));

    $user = User::factory()->create();
    $this->actingAs($user)
        ->get(route('driver.deliveries'))
        ->assertRedirect(route('dashboard'));

    $inactiveDriverUser = User::factory()->create();
    Driver::factory()->for($inactiveDriverUser)->create(['status' => 'inactive']);

    $this->actingAs($inactiveDriverUser)
        ->get(route('driver.deliveries'))
        ->assertForbidden();
});

test('staff accounts that use the driver sign in are sent to the staff dashboard', function () {
    $user = User::factory()->create([
        'email' => 'staff@example.test',
    ]);

    $this->get(route('driver.login'))->assertOk();
    $this->post(route('login.store'), [
        'email' => 'staff@example.test',
        'password' => 'password',
    ])->assertRedirect(route('driver.deliveries'));

    $this->get(route('driver.deliveries'))
        ->assertRedirect(route('dashboard'));
});

test('driver accounts cannot access staff dashboard or settings pages', function () {
    $user = User::factory()->create();
    Driver::factory()->for($user)->create();
    $this->actingAs($user);

    foreach (['dashboard', 'dispatches.index', 'profile.edit'] as $routeName) {
        $this->get(route($routeName))
            ->assertRedirect(route('driver.deliveries'));
    }
});

test('drivers see only their own deliveries scheduled for today', function () {
    $user = User::factory()->create();
    $driver = Driver::factory()->for($user)->create();
    $this->actingAs($user);

    $location = ClientLocation::factory()->create([
        'title' => 'Downtown Studio',
        'address' => '300 Main Street, Denver, CO',
    ]);
    $kit = Kit::factory()->create(['kit_number' => 'KIT-TODAY']);
    Dispatch::factory()
        ->for($driver)
        ->for($location)
        ->for($kit)
        ->create([
            'status' => 'staged',
            'delivery_datetime' => today()->setTime(15, 30),
        ]);

    $futureLocation = ClientLocation::factory()->create(['title' => 'Tomorrow Studio']);
    Dispatch::factory()
        ->for($driver)
        ->for($futureLocation, 'clientLocation')
        ->create(['delivery_datetime' => today()->addDay()->setTime(10, 0)]);

    $otherDriver = Driver::factory()->create();
    $otherLocation = ClientLocation::factory()->create(['title' => 'Other Driver Studio']);
    Dispatch::factory()
        ->for($otherDriver)
        ->for($otherLocation, 'clientLocation')
        ->create(['delivery_datetime' => today()->setTime(16, 0)]);

    $this->get(route('driver.deliveries'))
        ->assertOk()
        ->assertDontSee('Dashboard')
        ->assertDontSee('Operations')
        ->assertSee('Downtown Studio')
        ->assertSee('300 Main Street, Denver, CO')
        ->assertSee('KIT-TODAY')
        ->assertSee('Staged')
        ->assertSee('3:30 PM')
        ->assertSee('Open in Google Maps')
        ->assertDontSee('Tomorrow Studio')
        ->assertDontSee('Other Driver Studio');
});

test('drivers can advance their own dispatches but cannot mark them completed', function () {
    $user = User::factory()->create();
    $driver = Driver::factory()->for($user)->create();
    $dispatch = Dispatch::factory()
        ->for($driver)
        ->create([
            'status' => 'staged',
            'delivery_datetime' => today()->setTime(15, 30),
        ]);

    $component = Livewire::actingAs($user)->test(DriverDeliveries::class);

    $component->call('updateStatus', $dispatch->id)->assertHasNoErrors();
    expect($dispatch->fresh()->status)->toBe('in_transit');

    $component->call('updateStatus', $dispatch->id)->assertHasNoErrors();
    expect($dispatch->fresh()->status)->toBe('delivered');

    $component->call('updateStatus', $dispatch->id)->assertHasErrors(['status']);
    expect($dispatch->fresh()->status)->toBe('delivered');
});

test('drivers cannot update another drivers dispatch', function () {
    $user = User::factory()->create();
    Driver::factory()->for($user)->create();
    $otherDriver = Driver::factory()->create();
    $dispatch = Dispatch::factory()
        ->for($otherDriver)
        ->create(['delivery_datetime' => today()->setTime(15, 30)]);

    Livewire::actingAs($user)
        ->test(DriverDeliveries::class)
        ->call('updateStatus', $dispatch->id)
        ->assertStatus(404);
});

test('drivers can log out from the delivery portal', function () {
    $user = User::factory()->create();
    Driver::factory()->for($user)->create();
    $this->actingAs($user);

    Livewire::test(DriverDeliveries::class)
        ->call('logout')
        ->assertRedirect(route('driver.login'));

    $this->assertGuest();
});

test('the seeded driver can sign in with the driver credentials', function () {
    $this->seed(DriverSeeder::class);
    $this->get(route('driver.login'))->assertOk();

    $this->post(route('login.store'), [
        'email' => 'dylan.brody@example.test',
        'password' => 'admin',
    ])->assertRedirect(route('driver.deliveries'));

    $this->assertAuthenticated();
});
