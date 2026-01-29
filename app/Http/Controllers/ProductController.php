<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use Illuminate\Support\Str; // Tambahkan ini untuk generate UUID
use Illuminate\Support\Facades\File; // Tambahkan ini untuk hapus gambar

class ProductController extends Controller
{
    public function index(Request $request)
        {
            $currency = $request->session()->get('selectedCurrency', 'IDR');
            
            // 1. PANGGIL QUERY BUILDER (Belum dieksekusi)
            $query = Product::query(); 

            // 2. LOGIKA SEARCH (Lakukan INI DULUAN sebelum Paginate)
            // Ini akan mencari "YSL" di SELURUH database (mau dia di page 100 sekalipun)
            if ($request->has('search')) {
                $search = $request->query('search');
                
                $query->where(function($q) use ($search) {
                    // Cari berdasarkan Nama ATAU Kode (biar makin akurat)
                    $q->where('product_name', 'like', '%' . $search . '%')
                    ->orWhere('product_code', 'like', '%' . $search . '%');
                });
            }

            // 3. BARU PAGINATE (Potong hasilnya)
            // Kalau hasil search "YSL" cuma 1 biji, dia otomatis jadi Page 1.
            $products = $query->orderBy('created_at', 'desc')
                            ->paginate(10)
                            ->appends($request->all()); // Jaga biar search gak ilang pas pindah page

            return view('admin.products.index', compact('products', 'currency'));
        }

    public function create()
    {
        // Hapus pengambilan data brand & category
        return view('admin.products.create');
    }

    public function store(Request $request)
    {
        // 1. Validasi (Hapus id_brand & id_category)
        $request->validate([
            'product_name'  => 'required|string|max:255',
            'desc_product'  => 'nullable|string', // Boleh kosong
            'stock'         => 'required|numeric',
            'unit_price'    => 'required|numeric',
        ]);

        // 2. Simpan Data
        $product = new Product();
        $product->product_id    = Str::uuid(); // Generate ID otomatis
        $product->product_code  = $request->product_code ?? null; // Opsional
        $product->product_name  = strtoupper($request->product_name); // Paksa Kapital
        $product->desc_product  = $request->desc_product;
        $product->stock         = $request->stock;
        $product->unit_price    = $request->unit_price;
        


        // Upload Gambar
        if ($request->hasFile('product_image')) {
            $image = $request->file('product_image');
            $imageName = time() . '_' . $image->getClientOriginalName();
            $image->move(public_path('products'), $imageName);
            $product->product_image = 'products/' . $imageName;
        }

        $product->save();

        return redirect()->route('admin.products.index')->with('success', 'Product added successfully.');
    }

    public function show($id)
    {
        $product = Product::findOrFail($id);
        return view('admin.products.show', compact('product'));
    }

    public function edit($id)
    {
        $product = Product::findOrFail($id);
        return view('admin.products.edit', compact('product'));
    }

    public function update(Request $request, $id)
    {
        // 1. Validasi Update (Hapus id_brand & id_category)
        $request->validate([
            'product_name' => 'required|string|max:255',
            'stock'        => 'required|numeric',
            'unit_price'   => 'required|numeric',
        ]);

        $product = Product::findOrFail($id);
        
        $product->product_name  = strtoupper($request->product_name);
        $product->desc_product  = $request->desc_product;
        $product->stock         = $request->stock;
        $product->unit_price    = $request->unit_price;

        // Update Gambar
        if ($request->hasFile('product_image')) {
            // Hapus gambar lama jika ada
            if ($product->product_image && File::exists(public_path($product->product_image))) {
                File::delete(public_path($product->product_image));
            }

            $image = $request->file('product_image');
            $imageName = time() . '_' . $image->getClientOriginalName();
            $image->move(public_path('products'), $imageName);
            $product->product_image = 'products/' . $imageName;
        }

        $product->save();

        return redirect()->route('admin.products.index')->with('success', 'Product updated successfully.');
    }

    public function destroy($id)
    {
        $product = Product::findOrFail($id);
        
        // Hapus gambar fisik
        if ($product->product_image && File::exists(public_path($product->product_image))) {
            File::delete(public_path($product->product_image));
        }

        $product->delete();

        return redirect()->back()->with('success', 'Product deleted successfully.');
    }
}