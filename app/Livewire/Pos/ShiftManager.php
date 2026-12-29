<?php

namespace App\Livewire\Pos;

use App\Models\CashierShift;
use App\Services\ShiftService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Shift Kasir & Arus Kas')]
class ShiftManager extends Component
{
    public float $opening_cash = 0;

    public float $actual_cash = 0;

    public string $movement_type = 'out';

    public float $movement_amount = 0;

    public string $movement_description = '';

    public function openShift(ShiftService $shiftService): void
    {
        $this->validate([
            'opening_cash' => ['required', 'numeric', 'min:0'],
        ]);

        $shiftService->openShift(auth()->id(), $this->opening_cash);
        $this->opening_cash = 0;
        session()->flash('status', 'Shift kasir berhasil dibuka.');
    }

    public function addMovement(ShiftService $shiftService): void
    {
        $shift = CashierShift::query()->where('status', 'open')->latest('opened_at')->firstOrFail();

        $this->validate([
            'movement_type' => ['required', 'in:in,out'],
            'movement_amount' => ['required', 'numeric', 'min:1'],
            'movement_description' => ['required', 'string', 'max:255'],
        ]);

        $shiftService->recordMovement(
            shift: $shift,
            userId: auth()->id(),
            type: $this->movement_type,
            amount: $this->movement_amount,
            description: $this->movement_description,
        );

        $this->reset(['movement_amount', 'movement_description']);
        session()->flash('status', 'Mutasi kas berhasil dicatat.');
    }

    public function closeShift(ShiftService $shiftService): void
    {
        $shift = CashierShift::query()->where('status', 'open')->latest('opened_at')->firstOrFail();

        $this->validate([
            'actual_cash' => ['required', 'numeric', 'min:0'],
        ]);

        $shiftService->closeShift($shift, $this->actual_cash);
        $this->actual_cash = 0;
        session()->flash('status', 'Shift kasir berhasil ditutup.');
    }

    public function render(): View
    {
        $activeShift = CashierShift::query()
            ->with(['user', 'cashMovements'])
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();

        $recentShifts = CashierShift::query()
            ->with('user')
            ->latest('opened_at')
            ->limit(10)
            ->get();

        return view('livewire.pos.shift-manager', compact('activeShift', 'recentShifts'));
    }
}
