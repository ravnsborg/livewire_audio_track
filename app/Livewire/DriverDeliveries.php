<?php

namespace App\Livewire;

use App\Models\Dispatch;
use App\Models\Driver;
use App\Models\User;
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
    public function updateStatus(int $dispatchId): void
    {
        $this->resetValidation('status');

        $dispatch = $this->activeDriver()
            ->dispatches()
            ->whereDate('delivery_datetime', today())
            ->findOrFail($dispatchId);

        $nextStatus = match ($dispatch->status) {
            'staged' => 'in_transit',
            'in_transit' => 'delivered',
            default => null,
        };

        if ($nextStatus === null) {
            $this->addError('status', 'This delivery cannot be advanced from its current status.');

            return;
        }

        $dispatch->update(['status' => $nextStatus]);
        session()->flash('status', 'Delivery status updated.');
    }

    public function logout(): RedirectResponse
    {
        Auth::guard('web')->logout();
        session()->invalidate();
        session()->regenerateToken();

        return redirect()->route('driver.login');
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
        ]);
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
