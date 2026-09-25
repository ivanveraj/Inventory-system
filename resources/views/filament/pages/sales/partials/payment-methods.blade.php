{{-- Métodos de pago --}}
@php
    $posPayments = $this->splitPayments ?? [];
    $posTotal = (float) ($this->payableTotal ?? ($total ?? 0));
    $posPaid = collect($posPayments)->sum(fn($p) => (float) ($p['amount'] ?? 0));
    $posRemaining = max(0, round($posTotal - $posPaid, 2));
@endphp

<div class="flex flex-col gap-2 mt-6">
    <span class="text-sm font-medium">Métodos de pago</span>

    <div class="flex flex-col gap-2">
        @foreach ($posPayments as $i => $payment)
            @php
                $othersPaid = collect($posPayments)->except($i)->sum(fn($p) => (float) ($p['amount'] ?? 0));
                $maxForRow = max(0, round($posTotal - $othersPaid, 2));
            @endphp
            <div class="flex items-center gap-2" wire:key="pos-payment-{{ $i }}">
                <x-filament::input.wrapper class="w-40 shrink-0">
                    <x-filament::input.select wire:model.live="splitPayments.{{ $i }}.payment_method">
                        @foreach (\App\Enums\PaymentMethods::realCases() as $case)
                            <option value="{{ $case->value }}">{{ $case->getLabel() }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>

                <div class="flex-1">
                    <x-filament::input.wrapper prefix="$">
                        <x-filament::input
                            type="number"
                            min="0"
                            max="{{ $maxForRow }}"
                            step="1"
                            inputmode="numeric"
                            wire:model.live.debounce.400ms="splitPayments.{{ $i }}.amount"
                        />
                    </x-filament::input.wrapper>
                </div>

                @if (count($posPayments) > 1)
                    <x-filament::icon-button
                        icon="heroicon-o-trash"
                        color="danger"
                        label="Eliminar método"
                        wire:click="removePayment({{ $i }})"
                    />
                @endif
            </div>
        @endforeach
    </div>

    <div class="flex justify-between items-center">
        <x-filament::link tag="button" type="button" icon="heroicon-m-plus" wire:click="addPayment">
            Agregar método de pago
        </x-filament::link>
        <x-filament::button tag="button" type="button" size="xs" color="gray" outlined wire:click="fillExactPayment">
            Pago exacto
        </x-filament::button>
    </div>

    <div class="flex flex-col gap-1 border-t border-gray-200 dark:border-gray-700 pt-3 mt-1 text-sm">
        <div class="flex justify-between">
            <span>Pagado</span>
            <span>{{ formatMoney($posPaid) }}</span>
        </div>
        @if ($posRemaining > 0.009)
            <div class="flex justify-between font-semibold text-warning-600">
                <span>Restante</span>
                <span>{{ formatMoney($posRemaining) }}</span>
            </div>
        @else
            <div class="font-semibold text-success-600">Pago completo</div>
        @endif
    </div>
</div>
