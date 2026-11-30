<?php

use App\Livewire\Dashboard;
use App\Models\Client;
use App\Models\ClientLocation;
use App\Models\Dispatch;
use App\Models\Driver;
use App\Models\Kit;
use App\Models\User;
use Livewire\Livewire;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

it('shows the kit totals and only dispatches scheduled for today', function () {
    $this->travelTo(now()->startOfDay()->addHours(12));

    $availableKit = Kit::factory()->create(['status' => 'available']);
    Kit::factory()->create(['status' => 'pending_cleaning']);

    $client = Client::factory()->create(['name' => 'Today Client']);
    $location = ClientLocation::factory()
        ->for($client)
        ->create(['title' => 'Today Site']);
    $driverUser = User::factory()->create(['name' => 'Today Driver']);
    $driver = Driver::factory()->for($driverUser)->create();
    $futureClient = Client::factory()->create(['name' => 'Future Client']);
    $futureLocation = ClientLocation::factory()
        ->for($futureClient)
        ->create(['title' => 'Future Site']);

    Dispatch::factory()
        ->for($driver)
        ->for($location, 'clientLocation')
        ->for($availableKit)
        ->create([
            'status' => 'in_transit',
            'queue_position' => 1,
            'delivery_datetime' => today()->setTime(13, 0),
        ]);

    Dispatch::factory()
        ->for($driver)
        ->for($futureLocation, 'clientLocation')
        ->for($availableKit)
        ->create([
            'status' => 'in_transit',
            'delivery_datetime' => today()->addDay()->setTime(13, 0),
        ]);

    Livewire::test(Dashboard::class)
        ->assertSee('data-stat="total-kits">2</span>', false)
        ->assertSee('data-stat="in-transit-today">1</span>', false)
        ->assertSee('data-stat="pending-cleaning">1</span>', false)
        ->assertSee('Today Site')
        ->assertSee('Today Client')
        ->assertSee('Today Driver')
        ->assertDontSee('Future Site')
        ->assertDontSee('No dispatches are scheduled for today.');
});
