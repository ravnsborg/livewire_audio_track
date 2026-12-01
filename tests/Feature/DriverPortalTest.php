<?php

use App\Livewire\DriverDeliveries;
use App\Models\ClientLocation;
use App\Models\Dispatch;
use App\Models\Driver;
use App\Models\Kit;
use App\Models\User;
use Database\Seeders\DriverSeeder;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

test('drivers use the single login page and land on the driver portal', function () {
    $user = User::factory()->create([
        'email' => 'driver@example.test',
    ]);
    Driver::factory()->for($user)->create();

    $this->get(route('login'))
        ->assertOk()
        ->assertDontSee('Driver delivery login');
    $this->get('/driver/login')->assertNotFound();

    $this->post(route('login.store'), [
        'email' => 'driver@example.test',
        'password' => 'password',
    ])->assertRedirect(route('driver.deliveries'));

    $this->assertAuthenticatedAs($user);
    $this->get(route('driver.deliveries'))->assertOk();
});

test('only active driver profiles may view the driver portal', function () {
    $this->get(route('driver.deliveries'))
        ->assertRedirect(route('login'));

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

test('non-driver users use the single login page and land on the staff dashboard', function () {
    $user = User::factory()->create([
        'email' => 'staff@example.test',
    ]);

    $this->get(route('login'))->assertOk();
    $this->post(route('login.store'), [
        'email' => 'staff@example.test',
        'password' => 'password',
    ])->assertRedirect(route('dashboard'));

    $this->get(route('dashboard'))->assertOk();
    $this->get(route('driver.deliveries'))->assertRedirect(route('dashboard'));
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
        ->assertSee('position="top center"', false)
        ->assertDontSee('Dashboard')
        ->assertDontSee('Operations')
        ->assertDontSee('Dispatches')
        ->assertSee('Downtown Studio')
        ->assertSee('300 Main Street, Denver, CO')
        ->assertSee('KIT-TODAY')
        ->assertSee('Staged')
        ->assertSee('3:30 PM')
        ->assertSee('Open in Google Maps')
        ->assertDontSee('Tomorrow Studio')
        ->assertDontSee('Other Driver Studio');
});

test('drivers see todays deliveries in ascending delivery time', function () {
    $user = User::factory()->create();
    $driver = Driver::factory()->for($user)->create();

    $earlierLocation = ClientLocation::factory()->create(['title' => 'Earlier Delivery']);
    Dispatch::factory()
        ->for($driver)
        ->for($earlierLocation)
        ->create([
            'delivery_datetime' => today()->setTime(8, 0),
            'queue_position' => 2,
        ]);

    $laterLocation = ClientLocation::factory()->create(['title' => 'Later Delivery']);
    Dispatch::factory()
        ->for($driver)
        ->for($laterLocation)
        ->create([
            'delivery_datetime' => today()->setTime(10, 0),
            'queue_position' => 1,
        ]);

    Livewire::actingAs($user)
        ->test(DriverDeliveries::class)
        ->assertSeeInOrder(['Earlier Delivery', 'Later Delivery']);
});

test('drivers can reset their own dispatch to each non-staged status and see its update time', function () {
    $this->travelTo(Carbon::parse('2026-11-30 15:30:00'));

    $user = User::factory()->create();
    $driver = Driver::factory()->for($user)->create();
    $dispatch = Dispatch::factory()
        ->for($driver)
        ->create([
            'status' => 'delivered',
            'delivery_datetime' => today()->setTime(15, 30),
        ]);

    $component = Livewire::actingAs($user)->test(DriverDeliveries::class);

    $previousStatus = 'delivered';

    foreach (['in_transit', 'delivered'] as $status) {
        $component->call('updateStatus', $dispatch->id, $status)
            ->assertHasNoErrors()
            ->assertDispatched('toast-show', duration: 5000)
            ->assertSee('Last updated: Nov 30, 2026 3:30 PM');

        $updatedDispatch = $dispatch->fresh();

        expect($updatedDispatch->status)->toBe($status);
        expect($updatedDispatch->updated_at?->format('Y-m-d H:i:s'))
            ->toBe('2026-11-30 15:30:00');

        $this->assertDatabaseHas('dispatch_status_histories', [
            'dispatch_id' => $dispatch->id,
            'previous_status' => $previousStatus,
            'new_status' => $status,
            'changed_by_user_id' => $user->id,
            'changed_at' => '2026-11-30 15:30:00',
        ]);

        $previousStatus = $status;
    }
});

test('drivers cannot set a dispatch status to staged', function () {
    $user = User::factory()->create();
    $driver = Driver::factory()->for($user)->create();
    $dispatch = Dispatch::factory()
        ->for($driver)
        ->create([
            'status' => 'delivered',
            'delivery_datetime' => today()->setTime(15, 30),
        ]);

    Livewire::actingAs($user)
        ->test(DriverDeliveries::class)
        ->call('updateStatus', $dispatch->id, 'staged')
        ->assertHasErrors(['status']);

    $updatedDispatch = $dispatch->fresh();

    expect($updatedDispatch->status)->toBe('delivered');
    $this->assertDatabaseMissing('dispatch_status_histories', [
        'dispatch_id' => $dispatch->id,
    ]);
});

test('driver delivery cards offer each status except staged', function () {
    $user = User::factory()->create();
    $driver = Driver::factory()->for($user)->create();
    Dispatch::factory()
        ->for($driver)
        ->create([
            'status' => 'staged',
            'delivery_datetime' => today()->setTime(15, 30),
        ]);

    Livewire::actingAs($user)
        ->test(DriverDeliveries::class)
        ->assertSee('Set In Transit')
        ->assertSee('Set Delivered')
        ->assertDontSee('Set Staged');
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
        ->call('updateStatus', $dispatch->id, 'delivered')
        ->assertStatus(404);
});

test('drivers can log out from the delivery portal', function () {
    $user = User::factory()->create();
    Driver::factory()->for($user)->create();
    $this->actingAs($user);

    Livewire::test(DriverDeliveries::class)
        ->call('logout')
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('the seeded driver can sign in with the driver credentials', function () {
    $this->seed(DriverSeeder::class);
    $this->get(route('login'))->assertOk();

    $this->post(route('login.store'), [
        'email' => 'joedriver@audiotrack.com',
        'password' => 'admin',
    ])->assertRedirect(route('driver.deliveries'));

    $this->assertAuthenticated();
});
