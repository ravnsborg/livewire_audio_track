<?php

namespace App\Livewire;

use App\Models\Dispatch;
use App\Models\Driver;
use App\Models\Kit;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Dashboard')]
class Dashboard extends Component
{
    use WithPagination;

    public string $driverFilter = '';

    public function updatedDriverFilter(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $drivers = Driver::query()
            ->with('user:id,name')
            ->get(['id', 'user_id'])
            ->sortBy(fn (Driver $driver): string => $driver->user->name);

        return view('livewire.dashboard', [
            'totalKits' => Kit::query()->count(),
            'inTransitToday' => Dispatch::query()
                ->where('status', 'in_transit')
                ->whereDate('delivery_datetime', today())
                ->count(),
            'pendingCleaning' => Kit::query()
                ->where('status', 'pending_cleaning')
                ->count(),
            'drivers' => $drivers,
            'dispatches' => Dispatch::query()
                ->with(['clientLocation.client:id,name', 'kit:id,kit_number', 'driver.user:id,name'])
                ->whereDate('delivery_datetime', today())
                ->when($this->driverFilter !== '', fn ($query) => $query->where('driver_id', $this->driverFilter))
                ->orderBy('queue_position')
                ->orderBy('id')
                ->paginate(10),
            'statuses' => Dispatch::STATUSES,
        ]);
    }
}
