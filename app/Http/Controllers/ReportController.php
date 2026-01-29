<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Transaction;
use App\Models\Product;
use App\Models\ReceivingNotes;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class ReportController extends Controller
{
    public function ProductReport()
{
    $transactions = Transaction::select('product_name', DB::raw('SUM(qty) as total_qty'))
                    ->groupBy('product_name') // Kelompokkan berdasarkan nama
                    ->orderBy('total_qty', 'DESC') // Urutkan dari yang terlaris (opsional)
                    ->get();

    $totalQty = $transactions->sum('total_qty');

    $data = [
        'title' => 'Product Report',
        'date' => date('m/d/Y'),
        'transactions' => $transactions,
        'totalQty' => $totalQty
    ];

    $pdf = PDF::loadView('pdf.product_report', $data)->setPaper('A4');
    return $pdf->stream('product_report.pdf');
}

    public function salesReport(Request $request)
    {
        $currency = $request->session()->get('selectedCurrency', 'IDR');

        $transactions = Transaction::all();

        $totalIncome = $transactions->sum('total');

        $data = [
            'title' => 'Sales Report',
            'date' => date('m/d/Y'),
            'transactions' => $transactions,
            'totalIncome' => $totalIncome
        ];

        $pdf = PDF::loadView('pdf.sales_report', $data)->setPaper('A4');

        return $pdf->stream('sales_report.pdf');
    }

    public function invoice(Request $request)
    {
        $currency = $request->session()->get('selectedCurrency', 'IDR');


        $products = Product::all();
        $transactionNumber = $request->query('transaction_number');

        $transaction = Transaction::where('transaction_number', $transactionNumber)->first();

        if (!$transaction) {
            return redirect()->back()->with('error', 'Transaction not found');
        }

        // Format Transaksi: TRA-29-01-2026-1
        // Kita pecah berdasarkan "-"
        $parts = explode('-', $transactionNumber);

        // Pastikan formatnya sesuai harapan (minimal 5 bagian: TRA, 29, 01, 2026, 1)
        if (count($parts) >= 5) {
            $day   = $parts[1];
            $month = $parts[2];
            $year  = $parts[3];
            $sequence = $parts[4];
            
            // Format Invoice: INV/29/01/2026/1
            $invoiceNumber = "INV/$day/$month/$year/$sequence";
        } else {
            // Fallback jika format aneh
            $invoiceNumber = 'INV/' . $transactionNumber;
        }
 
        $invoiceData = [
            'invoiceId' => $invoiceNumber,
            'transactionDate' => $transaction->created_at->format('d-m-Y'),
            'productName' => $transaction->product_name,
            'quantity' => $transaction->qty,
            'unitPrice' => $transaction->unit_price, 
            'currency' =>  session('selectedCurrency', 'IDR'), // Perbaikan syntax error disini
            'total' => $transaction->total
        ];
        

        $pdf = PDF::loadView('pdf.invoice', compact('invoiceData'))->setPaper('A4');

        return $pdf->stream('invoice.pdf');
    }

    public function receivingNotes($id)
    {
        $receivingNotes = ReceivingNotes::where('id', $id)->get(); 

        $data = [
            'receivingNotes' => $receivingNotes,
        ];

        $pdf = Pdf::loadView('pdf.receiving_notes', $data);
        return $pdf->stream('receiving_note.pdf');
    }    

}
