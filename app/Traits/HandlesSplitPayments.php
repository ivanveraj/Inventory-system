<?php

namespace App\Traits;

use App\Enums\PaymentMethods;

trait HandlesSplitPayments
{
    public array $splitPayments = [];

    public float $payableTotal = 0;

    public ?int $paymentSaleId = null;

    public function initSplitPayments(float $total, ?int $saleId = null, bool $force = false): void
    {
        $total = round($total, 2);
        $this->payableTotal = $total;

        if (!$force && $saleId !== null && $this->paymentSaleId === $saleId && $this->splitPayments !== []) {
            return;
        }

        $this->paymentSaleId = $saleId;
        $this->splitPayments = [
            [
                'payment_method' => PaymentMethods::EFECTIVO->value,
                'amount' => $total > 0 ? $total : null,
            ],
        ];
    }

    public function addPayment(): void
    {
        $remaining = $this->splitPaymentsRemaining;
        $this->splitPayments[] = [
            'payment_method' => PaymentMethods::EFECTIVO->value,
            'amount' => $remaining > 0 ? $remaining : null,
        ];
    }

    public function removePayment(int $index): void
    {
        if (count($this->splitPayments) <= 1) {
            return;
        }

        unset($this->splitPayments[$index]);
        $this->splitPayments = array_values($this->splitPayments);
    }

    public function fillExactPayment(): void
    {
        $paid = collect($this->splitPayments)->sum(fn($payment) => (float) ($payment['amount'] ?? 0));
        $remaining = round($this->payableTotal - $paid, 2);

        if ($remaining <= 0) {
            if (count($this->splitPayments) === 1) {
                $this->splitPayments[0]['amount'] = $this->payableTotal;
            }

            return;
        }

        if (count($this->splitPayments) === 1) {
            $this->splitPayments[0]['amount'] = $this->payableTotal;

            return;
        }

        foreach ($this->splitPayments as $index => $payment) {
            if ((float) ($payment['amount'] ?? 0) <= 0) {
                $this->splitPayments[$index]['amount'] = $remaining;

                return;
            }
        }

        $lastIndex = count($this->splitPayments) - 1;
        $this->splitPayments[$lastIndex]['amount'] = round(
            ((float) ($this->splitPayments[$lastIndex]['amount'] ?? 0)) + $remaining,
            2
        );
        $this->clampSplitPaymentAmount($lastIndex);
    }

    public function updatedSplitPayments($value, $key): void
    {
        if (!is_string($key) || !str_ends_with($key, '.amount')) {
            return;
        }

        $index = (int) explode('.', $key)[0];
        $this->clampSplitPaymentAmount($index);
    }

    protected function clampSplitPaymentAmount(int $index): void
    {
        if (!isset($this->splitPayments[$index])) {
            return;
        }

        $othersPaid = collect($this->splitPayments)
            ->except($index)
            ->sum(fn($payment) => (float) ($payment['amount'] ?? 0));

        $maxForThis = max(0, round($this->payableTotal - $othersPaid, 2));
        $amount = max(0, (float) ($this->splitPayments[$index]['amount'] ?? 0));

        $this->splitPayments[$index]['amount'] = min($amount, $maxForThis);
    }

    public function getSplitPaymentsPaidProperty(): float
    {
        return round(collect($this->splitPayments)->sum(fn($payment) => (float) ($payment['amount'] ?? 0)), 2);
    }

    public function getSplitPaymentsRemainingProperty(): float
    {
        return max(0, round($this->payableTotal - $this->splitPaymentsPaid, 2));
    }
}
