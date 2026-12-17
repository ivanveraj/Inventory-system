<?php

namespace App\Http\Traits;

use App\Enums\PaymentMethods;
use App\Models\Day;
use App\Models\Extra;
use App\Models\ExtraHasHistoryProduct;
use App\Models\SaleTable;
use App\Models\Table;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

trait SaleTrait
{
    use GeneralTrait, SettingTrait, TableTrait;
    public function getSale($id)
    {
        return SaleTable::where('id', $id)->first();
    }

    public function getSales($state, $type)
    {
        return SaleTable::where('state', $state)->orderBy('id', 'ASC')->get();
    }
    public function getSalesType($type)
    {
        return SaleTable::where('type', $type)->orderBy('id', 'ASC')->get();
    }

    public function createSaleTable($table_id, $start_time, $state, $type, $client)
    {
        return SaleTable::create([
            'table_id' => $table_id,
            'start_time' => $start_time,
            'state' => $state,
            'type' => $type,
            'client' => $client
        ]);
    }
    public function getExtra($sale_id, $product_id)
    {
        return Extra::where('sale_id', $sale_id)->where('product_id', $product_id)->first();
    }

    public function getExtras($sale_id, $product_id)
    {
        return Extra::where('sale_id', $sale_id)->where('product_id', $product_id)->orderBy('created_at', 'DESC')->get();
    }

    public function getLastExtra($sale_id, $product_id)
    {
        return Extra::where('sale_id', $sale_id)->where('product_id', $product_id)->orderBy('created_at', 'DESC')->first();
    }

    public function getExtraById($id)
    {
        return Extra::where('id', $id)->first();
    }
    public function addExtra($sale_id, $product, $amount)
    {
        $extra = $this->getExtra($sale_id, $product->id);
        if (is_null($extra)) {
            Extra::create([
                'sale_id' => $sale_id,
                'product_id' => $product->id,
                'name' => $product->name,
                'price' => $product->saleprice,
                'amount' => $amount,
                'total' => $product->saleprice * $amount
            ]);
        } else {
            $extra->amount += $amount;
            $extra->total = $extra->amount * $extra->price;
            $extra->save();
        }
    }

    public function deleteSaleAll($sale)
    {
        Extra::where('sale_id', $sale->id)->delete();
        $sale->delete();
    }

    public function deleteSaleTable($table_id)
    {
        $sale = SaleTable::where('table_id', $table_id)->first();
        if (!is_null($sale)) {
            $sale->delete();
        }
    }

    public function deleteSaleAllTable($sale)
    {
        Extra::where('sale_id', $sale->id)->delete();
        $sale->start_time = null;
        $sale->save();
    }

    public function changeClient($sale, $client)
    {
        $sale->client = $client;
        $sale->save();
    }
    public function changeDay($total)
    {
        $day = getDay();
        $day = Day::where('id', $day)->first();
        $day->total += $total;
        $day->save();
    }

    public function getExtrasSale($sale_id)
    {
        return DB::table('extras')->select('extras.*', 'products.name', 'products.saleprice', 'history_products.buyprice')
            ->leftJoin('products', 'extras.product_id', '=', 'products.id')
            ->leftJoin('history_products', 'extras.history_p', '=', 'history_products.id')
            ->where('sale_id', $sale_id)->get();
    }

    public function getTotalSale($sale)
    {
        // Usar extras.total (precio cobrado al agregar), no el saleprice actual del producto
        $productsTotal = $sale->extras()->sum('total');
        $timeCharge = $this->resolveTimeCharge($sale, $productsTotal);

        return $timeCharge['price_time'] + $productsTotal;
    }

    public function calculateTotal($sale)
    {
        $productsTotal = $sale->extras->sum('total');
        $timeCharge = $this->resolveTimeCharge($sale, $productsTotal);
        $total = $timeCharge['price_time'] + $productsTotal;

        return '$' . number_format($total, 0);
    }

    /**
     * Calcula duración y cobro de tiempo. Si productos >= MontoGratisTiempo, no cobra tiempo.
     *
     * @return array{time: int|float, real_time: int|float, price_time: float|int, min_time_applied: bool, min_time_value: mixed, time_free: bool}
     */
    public function resolveTimeCharge($sale, $productsTotal = null): array
    {
        $result = [
            'time' => 0,
            'real_time' => 0,
            'price_time' => 0,
            'min_time_applied' => false,
            'min_time_value' => 0,
            'time_free' => false,
        ];

        if (is_null($sale->start_time) || (int) ($sale->type ?? 1) !== 1 || !$sale->table?->usesTime()) {
            return $result;
        }

        if ($productsTotal === null) {
            $productsTotal = $sale->extras->sum('total');
        }

        $realTime = DateDifference(date('Y-m-d H:i:s'), $sale->start_time);
        $result['real_time'] = $realTime;
        $result['time'] = $realTime;

        $threshold = (float) $this->getSetting('MontoGratisTiempo');
        if ($threshold > 0 && (float) $productsTotal >= $threshold) {
            $result['time_free'] = true;

            return $result;
        }

        $tiempoMinimo = $this->getSetting('TiempoMinimo');
        $result['min_time_value'] = $tiempoMinimo;

        $precioHora = $this->getHourlyRateForTable($sale->table);

        if ($realTime < $tiempoMinimo) {
            // En juegos el mínimo se calcula proporcional a su tarifa/hora; en billar usa PrecioMinimo
            $result['price_time'] = $sale->table?->isGames()
                ? round(($precioHora / 60) * $tiempoMinimo)
                : $this->getSetting('PrecioMinimo');
            $result['time'] = $tiempoMinimo;
            $result['min_time_applied'] = true;
        } else {
            $result['price_time'] = round(($precioHora / 60) * $realTime);
        }

        return $result;
    }

    /**
     * Tarifa por hora según tipo de mesa: juegos usa PrecioHoraJuegos; billar usa franja horaria.
     */
    public function getHourlyRateForTable($table = null): float
    {
        if ($table?->isGames()) {
            return (float) $this->getSetting('PrecioHoraJuegos');
        }

        return (float) $this->getPrecioActual();
    }

    public function getSalePayableTotal($sale): float
    {
        $productsTotal = (float) $sale->extras->sum('total');
        $timeCharge = $this->resolveTimeCharge($sale, $productsTotal);

        return (float) ($timeCharge['price_time'] + $productsTotal);
    }

    /**
     * @param  array<int, array{payment_method?: mixed, amount?: mixed}>  $payments
     * @return array<int, array{payment_method: string, amount: float}>
     */
    public function normalizePayments(array $payments): array
    {
        return collect($payments)
            ->map(function (array $payment): array {
                $method = $payment['payment_method'] ?? null;
                if ($method instanceof PaymentMethods) {
                    $method = $method->value;
                }

                return [
                    'payment_method' => is_string($method) ? $method : null,
                    'amount' => round((float) ($payment['amount'] ?? 0), 2),
                ];
            })
            ->filter(fn(array $payment) => $payment['payment_method'] && $payment['amount'] > 0)
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array{payment_method: string, amount: float}>  $payments
     */
    public function assertPaymentsMatchTotal(array $payments, float $total): void
    {
        $total = round($total, 2);
        $paid = round(collect($payments)->sum('amount'), 2);

        if ($payments === [] || abs($paid - $total) > 0.009) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'payments' => "Los pagos deben sumar exactamente " . formatMoney($total) . ". Pagado: " . formatMoney($paid) . ".",
            ]);
        }
    }

    /**
     * @param  array<int, array{payment_method: string, amount: float}>  $payments
     * @return array<int, array{payment_method: string, amount: float}>
     */
    public function formatPaymentsForReceipt(array $payments): array
    {
        return collect($payments)
            ->map(fn(array $payment) => [
                'payment_method' => PaymentMethods::tryFrom($payment['payment_method'])?->getLabel() ?? $payment['payment_method'],
                'amount' => $payment['amount'],
            ])
            ->all();
    }

    public function endSale($sale, array $payments = []): array
    {
        $receiptData = DB::transaction(function () use ($sale, $payments) {
            $sale->loadMissing(['extras.product', 'table']);

            $profit = 0;
            $productsTotal = $sale->extras->sum('total');
            $timeCharge = $this->resolveTimeCharge($sale, $productsTotal);

            $time = $timeCharge['time'];
            $realTime = $timeCharge['real_time'];
            $priceTime = $timeCharge['price_time'];
            $minTimeApplied = $timeCharge['min_time_applied'];
            $minTimeValue = $timeCharge['min_time_value'];
            $total = round((float) ($priceTime + $productsTotal), 2);

            $normalizedPayments = $this->normalizePayments($payments);
            if ($normalizedPayments === []) {
                $fallbackMethod = $sale->payment_method ?: PaymentMethods::EFECTIVO->value;
                $normalizedPayments = [[
                    'payment_method' => $fallbackMethod,
                    'amount' => $total,
                ]];
            }
            $this->assertPaymentsMatchTotal($normalizedPayments, $total);

            $client = ((int) $sale->type === 1)
                ? ($sale->table?->name ?? 'Mesa X')
                : ($sale->client ?? 'Sin nombre');

            $historySale = $this->createHistorySale($client, 0, $priceTime, $time, Auth::id());

            $items = [];
            $runningTotal = $priceTime;
            foreach ($sale->extras as $extra) {
                $unitPrice = $extra->price;
                $runningTotal += $extra->total;
                $profit += ($unitPrice - ($extra->product?->buyprice ?? 0)) * $extra->amount;
                $this->createHistoryProductSale($historySale->id, $extra->product_id, $extra->amount, $unitPrice);

                $items[] = [
                    'name' => $extra->name,
                    'amount' => $extra->amount,
                    'price' => $unitPrice,
                    'total' => $extra->total,
                ];
            }

            $profit += $priceTime;
            $total = round((float) $runningTotal, 2);

            foreach ($normalizedPayments as $payment) {
                \App\Models\HistorySalePayment::create([
                    'history_sale_id' => $historySale->id,
                    'payment_method' => $payment['payment_method'],
                    'amount' => $payment['amount'],
                ]);
            }

            $day = getDay();
            $day->total += $total;
            $day->profit += $profit;
            $day->save();

            $historySale->total = $total;
            $historySale->save();

            $formattedPayments = $this->formatPaymentsForReceipt($normalizedPayments);

            $receiptData = [
                'sale_id' => $sale->id,
                'history_sale_id' => $historySale->id,
                'client' => $client,
                'payment_method' => count($formattedPayments) === 1
                    ? $formattedPayments[0]['payment_method']
                    : 'Mixto',
                'payments' => $formattedPayments,
                'time' => $time,
                'real_time' => $realTime,
                'min_time_applied' => $minTimeApplied,
                'min_time_value' => $minTimeValue,
                'price_time' => $priceTime,
                'time_free' => $timeCharge['time_free'],
                'start_time' => $sale->start_time ? Carbon::parse($sale->start_time)->format('d/m/Y H:i') : null,
                'end_time' => now()->format('d/m/Y H:i'),
                'items' => $items,
                'total' => $total,
                'date' => now()->format('d/m/Y H:i'),
            ];

            if ((int) $sale->type === 1) {
                $this->deleteSaleAllTable($sale);
                $sale->payment_method = PaymentMethods::EFECTIVO->value;
                $sale->save();
                if ($sale->table?->usesTime()) {
                    $this->addTimeHistoryTable($day->id, $sale->table_id, $time, $priceTime);
                }
            } else {
                $this->deleteSaleAll($sale);
            }

            return $receiptData;
        });

        $this->customNotification('success', 'Éxito', 'La venta se finalizó correctamente.');

        return $receiptData;
    }

    public function getPrecioActual()
    {
        $now = Carbon::now();
        $horaCambio = Carbon::createFromFormat('H:i:s', $this->getSetting('HoraCambio'));
        $inicioDia = Carbon::createFromTime(7, 0, 0); // 7:00 AM

        if ($horaCambio->gt($inicioDia)) {
            // Rango cruza medianoche: de horaCambio (ej. 16:00) hasta 07:00 del día siguiente
            if ($now->gte($horaCambio) || $now->lt($inicioDia)) {
                return $this->getSetting('PrecioHoraPrincipal'); // $7200
            }
        } else {
            // Rango normal: de horaCambio a inicioDia dentro del mismo día
            if ($now->between($horaCambio, $inicioDia)) {
                return $this->getSetting('PrecioHoraPrincipal'); // $7200
            }
        }

        // En todos los demás casos, aplicar precio secundario
        return $this->getSetting('PrecioHoraSecundario'); // $3000
    }
}
