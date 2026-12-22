<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PosShift;
use Illuminate\Contracts\View\View;

/** Print-only pages of the POS: the 80mm sale receipt and a shift's Z-report. */
class PosReportController extends Controller
{
    public function receipt(Order $order): View
    {
        return view('invoices.receipt', ['order' => $order->load('items', 'cashier', 'refunds')]);
    }

    public function zreport(PosShift $shift): View
    {
        return view('invoices.zreport', ['shift' => $shift->load('user'), 'summary' => $shift->summary()]);
    }
}
