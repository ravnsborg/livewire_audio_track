<?php

namespace App\Livewire;

use App\Models\Dispatch;
use App\Models\Driver;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.driver')]
#[Title('Driver Deliveries')]
class DriverDeliveries extends Component
{
    public function updateStatus(int $dispatchId, string $status): void
    {
        $this->resetValidation('status');

        $dispatch = $this->activeDriver()
            ->dispatches()
            ->whereDate('delivery_datetime', today())
            ->findOrFail($dispatchId);

        $driverStatus = match ($status) {
            'in_transit' => 'in_transit',
            'delivered' => 'delivered',
            'completed' => 'completed',
            default => null,
        };

        if ($driverStatus === null) {
            $this->addError('status', 'Drivers cannot set a delivery to Staged.');

            return;
        }

        $dispatch->status = $driverStatus;
        $dispatch->save();

        Flux::toast(text: 'Delivery status updated.', duration: 5000, variant: 'success');
    }

    public function logout(): RedirectResponse
    {
        Auth::guard('web')->logout();
        session()->invalidate();
        session()->regenerateToken();

        return redirect()->route('login');
    }

    public function render(): View
    {
        $dispatches = $this->activeDriver()
            ->dispatches()
            ->with(['clientLocation', 'kit'])
            ->whereDate('delivery_datetime', today())
            ->orderBy('queue_position')
            ->orderBy('delivery_datetime')
            ->orderBy('id')
            ->get();

        return view('livewire.driver-deliveries', [
            'dispatches' => $dispatches,
            'statuses' => Dispatch::STATUSES,
            'driverStatuses' => $this->driverStatuses(),
        ]);
    }

    /** @return array<string, string> */
    private function driverStatuses(): array
    {
        $statuses = Dispatch::STATUSES;
        unset($statuses['staged']);

        return $statuses;
    }

    private function activeDriver(): Driver
    {
        $user = Auth::user();

        abort_unless($user instanceof User, 403);

        return $user->driver()
            ->where('status', 'active')
            ->firstOrFail();
    }
}
