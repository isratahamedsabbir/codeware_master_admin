<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Support\PrintAssets;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use Symfony\Component\HttpFoundation\Response;

class InvoiceController extends Controller
{
    public function show(Request $request, Order $order): View
    {
        return $this->render($order, route('admin.orders.invoice.download', $order), route('admin.orders.warranty', $order));
    }

    public function download(Request $request, Order $order): Response
    {
        return $this->downloadPdf($order);
    }

    /**
     * A minimal, print-only page (name + phone + shipping address, nothing
     * else — no prices, no items) for printing a shipping label separately
     * from the full invoice. Carries the same QR (→ public invoice page) as
     * the full invoice, so a delivery rider can scan the label itself.
     */
    public function address(Request $request, Order $order): View
    {
        return view('invoices.address', [
            'order' => $order,
            'qrCode' => $this->qrCode($order),
        ]);
    }

    public function publicShow(Request $request, Order $order): View
    {
        return $this->render($order, URL::signedRoute('invoices.public.download', ['order' => $order->order_number]), URL::signedRoute('invoices.public.warranty', ['order' => $order->order_number]));
    }

    public function publicDownload(Request $request, Order $order): Response
    {
        return $this->downloadPdf($order);
    }

    public function dealerShow(Request $request, Order $order): View
    {
        $this->authorizeDealerOrder($order);

        return $this->render($order, route('dealer.orders.invoice.download', $order));
    }

    public function dealerDownload(Request $request, Order $order): Response
    {
        $this->authorizeDealerOrder($order);

        return $this->downloadPdf($order);
    }

    /**
     * 404s (not 403) when none of this order's items belong to the current
     * user's dealers — same ownership check as Dealer\Orders\Show::mount(),
     * so a dealer can't even confirm another dealer's order exists.
     */
    private function authorizeDealerOrder(Order $order): void
    {
        $dealerIds = auth()->user()->dealers()->pluck('product_dealers.id');

        abort_unless(
            $order->items()->whereHas('product', fn ($q) => $q->whereIn('dealer_id', $dealerIds))->exists(),
            404,
        );
    }

    private function render(Order $order, string $downloadUrl, ?string $warrantyUrl = null): View
    {
        $order->load(['items.product', 'transactions']);

        return view('invoices.show', [
            'order' => $order,
            'qrCode' => $this->qrCode($order),
            'logo' => PrintAssets::logoDataUri(),
            'downloadUrl' => $downloadUrl,
            'warrantyUrl' => $warrantyUrl !== null && $order->items->contains(fn ($item) => $item->product?->hasWarranty()) ? $warrantyUrl : null,
            'forPdf' => false,
        ]);
    }

    /**
     * Rendered with mPDF rather than DomPDF: DomPDF has no complex-script
     * shaping, so Bangla names, addresses and product titles came out as boxes
     * or broken conjuncts. mPDF shapes Bengali (OpenType layout) when the font
     * carries the tables — Noto Sans Bengali, bundled in resources/fonts, does.
     */
    private function downloadPdf(Order $order): Response
    {
        $order->load(['items.product', 'transactions']);

        $html = view('invoices.show', [
            'order' => $order,
            'qrCode' => $this->qrCode($order),
            'logo' => PrintAssets::logoDataUri(),
            'downloadUrl' => null,
            'warrantyUrl' => null,
            'forPdf' => true,
        ])->render();

        $fontDirs = (new ConfigVariables)->getDefaults()['fontDir'];
        $fontData = (new FontVariables)->getDefaults()['fontdata'];

        $tempDir = storage_path('app/mpdf');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 12,
            'margin_right' => 12,
            'margin_top' => 12,
            'margin_bottom' => 12,
            'tempDir' => $tempDir,
            'fontDir' => array_merge($fontDirs, [resource_path('fonts')]),
            'fontdata' => $fontData + [
                'hindsiliguri' => [
                    'R' => 'HindSiliguri-Regular.ttf',
                    'B' => 'HindSiliguri-Bold.ttf',
                    'useOTL' => 0xFF,
                ],
            ],
            'default_font' => 'hindsiliguri',
        ]);

        $mpdf->WriteHTML($html);

        return response($mpdf->Output('', Destination::STRING_RETURN), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="invoice-'.$order->order_number.'.pdf"',
        ]);
    }

    /**
     * QR always points at the permanent, signed public invoice page — scanning
     * it lets a customer view/print/download the invoice without logging in,
     * whether the invoice was printed from the admin panel or handed over
     * physically.
     */
    private function qrCode(Order $order): string
    {
        $url = URL::signedRoute('invoices.public.show', ['order' => $order->order_number]);

        $result = (new Builder(writer: new PngWriter))->build(
            data: $url,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: 220,
            margin: 8,
        );

        return $result->getDataUri();
    }
}
