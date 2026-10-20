<?php

namespace App\Domain\Payments\Contracts;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

interface PaymentOrderProvider
{
    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function fetchOrders(CarbonInterface $from, CarbonInterface $until): Collection;
}
