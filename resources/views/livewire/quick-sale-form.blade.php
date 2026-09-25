<x-filament::section class="h-fit col-span-2">
    <h2 class="font-bold text-center">Venta Rápida</h2>
    <div class="space-y-4">
        <form wire:submit="processSale">
            {{ $this->form }}

            @include('filament.pages.sales.partials.payment-methods', [
                'total' => $this->data['total_sale'] ?? 0,
            ])

            <div class="flex justify-center mt-4">
                <x-filament::button type="submit" size="lg" color="info" class="text-xl font-bold">
                    Total a pagar: {{ formatMoney($this->data['total_sale'] ?? 0) }}
                </x-filament::button>
            </div>
        </form>

        <x-filament-actions::modals />
    </div>
</x-filament::section>
