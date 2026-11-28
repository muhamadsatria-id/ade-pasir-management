<?php

namespace App\Http\Controllers;

use App\Models\ReceivablePayment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RiwayatPembayaranController extends Controller
{
    public function index(Request $request): View
    {
        $tglDari = $this->validDate($request->query('tgl_dari'));
        $tglSampai = $this->validDate($request->query('tgl_sampai'));
        $namaToko = trim((string) $request->query('nama_toko', ''));
        $noInvoice = trim((string) $request->query('no_invoice', ''));

        $query = ReceivablePayment::query()
            ->with('salesOrder.sales')
            ->whereHas('salesOrder')
            ->when($tglDari !== null, fn ($query) => $query->whereDate('tgl_bayar', '>=', $tglDari))
            ->when($tglSampai !== null, fn ($query) => $query->whereDate('tgl_bayar', '<=', $tglSampai))
            ->when($namaToko !== '', fn ($query) => $query->whereHas('salesOrder', fn ($order) => $order->where('nama_pelanggan', 'like', '%'.$namaToko.'%')))
            ->when($noInvoice !== '', fn ($query) => $query->whereHas('salesOrder', fn ($order) => $order->where('no_invoice', 'like', '%'.$noInvoice.'%')));

        $totalNominal = (int) (clone $query)->sum('nominal');
        $payments = $query->orderByDesc('tgl_bayar')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('pages.riwayat_pembayaran.index', [
            'payments' => $payments,
            'tglDari' => $tglDari,
            'tglSampai' => $tglSampai,
            'namaToko' => $namaToko,
            'noInvoice' => $noInvoice,
            'totalPembayaran' => $payments->total(),
            'totalNominal' => $totalNominal,
        ]);
    }

    private function validDate(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $date = trim($value);

        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts)) {
            return null;
        }

        return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]) ? $date : null;
    }
}
