<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PosShift;
use App\Support\AdminAccess;
use Illuminate\Contracts\View\View;

/** Print-only pages of the POS: the 80mm sale receipt and a shift's Z-report. */
class PosReportController extends Controller
{
    public function receipt(Order $order): View
    {
        // The till reprints its own sales; any other order needs "view orders".
        abort_unless($order->source === 'pos' || AdminAccess::allows(auth()->user(), ['orders'], 'view'), 403);

        return view('invoices.receipt', ['order' => $order->load('items', 'cashier', 'refunds')]);
    }

    public function zreport(PosShift $shift): View
    {
        // A cashier sees the till they ran; everybody's needs "view reports".
        abort_unless((int) $shift->user_id === (int) auth()->id() || AdminAccess::allows(auth()->user(), ['reports'], 'view'), 403);

        return view('invoices.zreport', ['shift' => $shift->load('user'), 'summary' => $shift->summary()]);
    }
}
