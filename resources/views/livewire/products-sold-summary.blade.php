<div>
    {{ $this->table }}

    @if ($summary['total_products'] > 0)
        <x-filament::section class="mt-4">
            <div class="grid grid-cols-3 gap-4 text-center">
                <div>
                    <p class="text-sm">Productos Diferentes</p>
                    <p class="text-xl font-bold">{{ $summary['total_products'] }}</p>
                </div>
                <div>
                    <p class="text-sm">Unidades Vendidas</p>
                    <p class="text-xl font-bold">{{ $summary['total_quantity'] }}</p>
                </div>
                <div>
                    <p class="text-sm">Total Vendido</p>
                    <p class="text-xl font-bold">{{ formatMoney($summary['total_amount']) }}</p>
                </div>
            </div>
        </x-filament::section>
    @endif
</div>
