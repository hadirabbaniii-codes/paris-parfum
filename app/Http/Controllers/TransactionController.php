<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\Product;
use App\Models\Currency;
use Illuminate\Http\Request;
use Midtrans\Config;
use Midtrans\Snap;
use App\Services\ZohoService;
use Illuminate\Support\Facades\Log;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        // 1. Mulai Query
        $query = Transaction::query();
        $selectedCurrency = session('selectedCurrency', 'IDR');

        // 2. Logic Filter (Tanggal, Bulan, Tahun)
        if ($request->filled('filter_date')) {
            $query->whereDate('created_at', $request->filter_date);
        }
        if ($request->filled('filter_month')) {
            $query->whereMonth('created_at', $request->filter_month);
        }
        if ($request->filled('filter_year')) {
            $query->whereYear('created_at', $request->filter_year);
        }

        // 3. Search (Bawaan Anda)
        if ($request->has('search')) {
            $search = $request->query('search');
            $query->where(function($q) use ($search) {
                $q->where('transaction_number', 'like', '%' . $search . '%')
                ->orWhere('product_name', 'like', '%' . $search . '%');
            });
        }

        // 3. Eksekusi Query
        // - orderBy('created_at', 'desc'): Biar yang baru diinput muncul paling atas
        // - with(...): Tetap saya biarkan, tapi kalau data excel null dia aman
        // - appends($request->all()): INI KUNCINYA. Biar filter gak hilang pas ganti halaman
        $transactions = $query->orderBy('created_at', 'DESC')
                            ->paginate(10)
                            ->appends($request->all());

        return view('kasir.transaction.index', compact('transactions','selectedCurrency'));
    }

    public function indexAdmin(Request $request)
    {
        // 1. Mulai Query
        $query = Transaction::query();

        // 2. Logic Filter (Tanggal, Bulan, Tahun)
        if ($request->filled('filter_date')) {
            $query->whereDate('created_at', $request->filter_date);
        }
        if ($request->filled('filter_month')) {
            $query->whereMonth('created_at', $request->filter_month);
        }
        if ($request->filled('filter_year')) {
            $query->whereYear('created_at', $request->filter_year);
        }

        // 3. Search (Bawaan Anda)
        if ($request->has('search')) {
            $search = $request->query('search');
            $query->where(function($q) use ($search) {
                $q->where('transaction_number', 'like', '%' . $search . '%')
                ->orWhere('product_name', 'like', '%' . $search . '%');
            });
        }

        // 4. Eksekusi
        $transactions = $query->orderBy('created_at', 'DESC')
                            ->paginate(10)
                            ->appends($request->all()); // <--- INI SOLUSI AGAR FILTER GAK HILANG

        return view('Admin.transaction.index', compact('transactions'));
    }

    public function add()
    {
        $products = Product::all();
        $transactions = Transaction::orderBy('created_at', 'DESC')->paginate(10);
        return view('kasir.transaction.create', compact('products', 'transactions'));
    }

    public function store(Request $request)
    {
        // 1. VALIDASI
        $request->validate([
            'product_id' => 'required|exists:products,product_id',
            'qty' => 'required|integer|min:1',
            'product_id_2' => 'required_if:is_mix,1', 
        ]);

        // 2. LOGIKA PRODUK & STOK (Sama seperti sebelumnya)
        $product1 = Product::findOrFail($request->product_id);
        $finalProductName = $product1->product_name;
        $unitPrice = $product1->unit_price;
        $qty = $request->qty;
        
        // Cek stok 1
        $qtyNeeded1 = $request->has('is_mix') ? ($qty / 2) : $qty;
        if ($product1->stock < $qtyNeeded1) {
             return redirect()->back()->with('error', "Stok {$product1->product_name} tidak cukup.");
        }

        // Cek Mix
        $product2 = null;
        if ($request->has('is_mix')) {
            $product2 = Product::findOrFail($request->product_id_2);
            $qtyNeeded2 = $qty / 2;
            if ($product2->stock < $qtyNeeded2) {
                return redirect()->back()->with('error', "Stok {$product2->product_name} tidak cukup.");
            }
            $finalProductName = "MIX: " . $product1->product_name . " + " . $product2->product_name;
            $unitPrice = ($product1->unit_price + $product2->unit_price) / 2;
        }

        // 3. HITUNG TOTAL & SPRAY
        $total = $unitPrice * $qty; 
        $hasSpray = $request->has('has_spray') ? true : false;
        if ($hasSpray) {
            $total += 5000;
        }

        // 4. GENERATE NOMOR TRANSAKSI
        $today = date('d-m-Y');
        $todayTransactionCount = Transaction::whereDate('created_at', now()->format('Y-m-d'))->count();
        $transactionNumber = 'TRA-' . $today . '-' . ($todayTransactionCount + 1);

        // 5. SIMPAN KE DATABASE (Status Pending)
        $transaction = new Transaction();
        $transaction->transaction_number = $transactionNumber;
        $transaction->product_name = $finalProductName;
        $transaction->unit_price = $unitPrice;
        $transaction->qty = $qty;
        $transaction->total = $total;
        $transaction->has_spray = $hasSpray;
        $transaction->is_mix = $request->has('is_mix') ? true : false;
        $transaction->payment_status = 'pending'; // Default Pending
        $transaction->save();

        // 6. KURANGI STOK
        if ($request->has('is_mix')) {
            $product1->decrement('stock', $qty / 2);
            $product2->decrement('stock', $qty / 2);
        } else {
            $product1->decrement('stock', $qty);
        }

        // --- 7. LOGIKA BARU: MINTA TOKEN KE MIDTRANS ---
        try {
            // Set your Merchant Server Key
            Config::$serverKey = config('midtrans.server_key');
            // Set to Development/Sandbox Environment (default). Set to true for Production Environment (accept real transaction).
            Config::$isProduction = config('midtrans.is_production');
            // Set sanitization on (default)
            Config::$isSanitized = true;
            // Set 3DS transaction for credit card to true
            Config::$is3ds = true;

            // Siapkan Parameter Midtrans
            $params = [
                'transaction_details' => [
                    'order_id' => $transaction->transaction_number,
                    'gross_amount' => (int) $transaction->total,
                ],
                'item_details' => [
                    [
                        'id' => $request->product_id,
                        'price' => (int) $transaction->total,
                        'quantity' => 1,
                        'name' => substr($finalProductName, 0, 49), // Nama produk (max 50 char)
                    ]
                ],
                'customer_details' => [
                    'first_name' => 'Pelanggan',
                    'email' => 'guest@example.com',
                ],
            ];

            // Minta Snap Token
            $snapToken = Snap::getSnapToken($params);
            
            // Update Database dengan Token
            $transaction->snap_token = $snapToken;
            $transaction->save();

            // Redirect ke Halaman Pembayaran (Show)
            return redirect()->route('kasir.transaction.show', $transaction->transaction_number);

        } catch (\Exception $e) {
            return redirect()->route('kasir.transaction.index')->with('error', 'Gagal request Midtrans: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $transaction = Transaction::findOrFail($id);
        return view('kasir.transaction.show', compact('transaction'));
    }

    public function callback(Request $request)
    {
        // 1. Ambil Server Key dari Config
        $serverKey = config('midtrans.server_key');

        // 2. Buat Signature Key Validasi (Cara membedakan pesan asli Midtrans vs Hacker)
        // Rumus: SHA512(order_id + status_code + gross_amount + server_key)
        $hashed = hash("sha512", $request->order_id . $request->status_code . $request->gross_amount . $serverKey);

        // 3. Cek Apakah Signature Cocok?
        if ($hashed == $request->signature_key) {
            
            // 4. Cek Status Transaksi dari Midtrans
            // capture = pembayaran kartu kredit berhasil
            // settlement = pembayaran sukses (e-wallet, transfer, qris)
            if ($request->transaction_status == 'capture' || $request->transaction_status == 'settlement') {
                
                // Cari Transaksi di Database kita berdasarkan Nomor Transaksi (order_id)
                $transaction = Transaction::where('transaction_number', $request->order_id)->first();
                
                if ($transaction) {
                    // UPDATE DATABASE JADI PAID
                    $transaction->update([
                        'payment_status' => 'paid',
                        'payment_type'   => $request->payment_type // simpan tipe bayar (gopay/bca/dll)
                    ]);

                    // ==================================================
                    // 2. KIRIM KE ZOHO ANALYTICS (Kode Baru Disini)
                    // ==================================================
                    try {
                        // Panggil Service yang sudah kita buat
                        $zoho = new ZohoService();
                        $zoho->pushTransaction($transaction);
                        
                        Log::info("Zoho Sync Berhasil: " . $transaction->transaction_number);
                    } catch (\Exception $e) {
                        // Pakai try-catch agar kalau Zoho error/down, 
                        // status 'paid' di database kita TETAP AMAN (tidak rollback).
                        Log::error("Zoho Sync Gagal: " . $e->getMessage());
                    }
                }
                
            }
        }

        // Balas ke Midtrans bahwa kita sudah terima notifnya
        return response()->json(['status' => 'success']);
    }
}
