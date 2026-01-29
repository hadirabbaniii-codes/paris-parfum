<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ParfumImportSeeder extends Seeder
{
    public function run()
    {
        // 1. BERSIHKAN DATABASE LAMA
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('transaction')->truncate();
        DB::table('products')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        
        echo "Database dibersihkan. Memulai import...\n";

        // ==========================================
        // BAGIAN 1: IMPORT PRODUK (List Harga)
        // ==========================================
        $pathProduk = database_path('seeders/list_harga_parfume.csv');
        if (file_exists($pathProduk)) {
            // Auto-detect delimiter (Koma atau Titik Koma)
            // $delimiter = $this->detectDelimiter($pathProduk);
            // echo "Produk Delimiter detected: '$delimiter'\n";

            $file = fopen($pathProduk, 'r');
            fgetcsv($file, 1000, ";"); // Skip Header

            while (($row = fgetcsv($file, 1000, ";")) !== FALSE) {
                // Pastikan baris memiliki data nama (Kolom index 1)
                if (empty($row[1])) continue;

                // Ambil Harga dari Kolom index 3
                $rawPrice = $row[1] ?? 0;
                $cleanPrice = $this->cleanPrice($rawPrice);

                DB::table('products')->insert([
                    'product_id'    => Str::uuid(),
                    'product_code'  => $row[2] ?? null, 
                    'product_name'  => strtoupper(trim($row[0])), // SIMPAN UPPERCASE
                    'desc_product'  => 'Parfum Refill',
                    'stock'         => 1000,            
                    'unit_price'    => $rawPrice, 
                    'id_brand'      => null,
                    'id_category'   => null,
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ]);

            }
            fclose($file);
            echo "Sukses Import Produk!\n";
        }

        // ==========================================
        // BAGIAN 2: IMPORT TRANSAKSI
        // ==========================================
        $pathTrans = database_path('seeders/transaksi.csv');
        if (file_exists($pathTrans)) {
            // $delimiter = $this->detectDelimiter($pathTrans);
            // echo "Transaksi Delimiter detected: '$delimiter'\n";

            $file = fopen($pathTrans, 'r');
            fgetcsv($file, 1000, ";"); // Skip Header

            while (($row = fgetcsv($file, 1000, ";")) !== FALSE) {
                if (empty($row[1])) continue;

                // 1. Parsing Tanggal
                $tanggalAsli = $row[2]; 
                $timestampDb = $this->parseDate($tanggalAsli);

                // 2. SMART MATCHING NAME (Cari Produk yang Cocok)
                $transName = strtoupper(trim($row[1])); // Nama di Transaksi (misal: JAYROSE GREY)
                
                // Strategi 1: Cari Persis
                $produk = DB::table('products')->where('product_name', $transName)->first();

                // Strategi 2: Cari Mirip (Jika Transaksi mengandung Nama Produk)
                // Contoh: Transaksi "JAYROSE GREY" akan ketemu Produk "JAYROSE"
                if (!$produk) {
                    // Ambil semua produk, cari yang namanya ada di dalam string transaksi
                    $produk = DB::table('products')->get()->filter(function($p) use ($transName) {
                        return str_contains($transName, $p->product_name); 
                    })->first();
                }

                $hargaSatuan = $produk ? $produk->unit_price : 0;
                
                // Debugging kecil jika harga masih 0
                if ($hargaSatuan == 0) {
                    echo "Warning: Produk '$transName' tidak ditemukan di Master Produk (Set ke 0).\n";
                }

                // 3. Bersihkan Total
                $totalRaw = $row[4] ?? 0;
                $totalClean = $this->cleanPrice($totalRaw);

                DB::table('transaction')->insert([
                    'transaction_number' => 'TRX-' . Str::uuid(), 
                    'product_name'       => $transName, // Simpan nama asli transaksi
                    'created_at'         => $timestampDb,
                    'updated_at'         => $timestampDb,
                    'qty'                => (int) ($row[3] ?? 0),   
                    'total'              => $totalClean, 
                    'unit_price'         => $hargaSatuan, 
                    'id_brand'           => null,
                    'id_category'        => null,
                ]);
            }
            fclose($file);
            echo "Sukses Import Transaksi!\n";
        }
    }

    // FUNGSI DETEKSI DELIMITER (Koma atau Titik Koma)
    private function detectDelimiter($file)
    {
        $handle = fopen($file, "r");
        $firstLine = fgets($handle);
        fclose($handle);
        
        // Jika ada titik koma, return titik koma. Jika tidak, return koma.
        return (strpos($firstLine, ';') !== false) ? ';' : ',';
    }

    // FUNGSI PEMBERSIH ANGKA (SUPER ROBUST)
    private function cleanPrice($price)
    {
        // Ubah ke string dulu
        $price = (string)$price;

        // Buang "Rp", spasi, dan karakter aneh
        $price = str_replace(['Rp', ' ', 'rp', 'RP'], '', $price);

        // Cek apakah format Indonesia (Ribuan pakai Titik)?
        // Contoh: 25.000 -> 25000
        if (strpos($price, '.') !== false && strpos($price, ',') === false) {
            // Asumsi titik adalah ribuan, buang titiknya
            $price = str_replace('.', '', $price);
        }
        // Cek format Excel desimal (2500,00) -> Ambil depan koma
        elseif (strpos($price, ',') !== false) {
             $parts = explode(',', $price);
             $price = $parts[0]; // Ambil 2500 dari 2500,00
             // Buang titik jika ada (misal 1.250,00)
             $price = str_replace('.', '', $price);
        }
        
        // Terakhir, ambil hanya angka
        return (float) preg_replace('/[^0-9]/', '', $price);
    }

    // FUNGSI PARSE TANGGAL
    private function parseDate($dateStr)
    {
        try {
            // Coba format d/m/Y (01/12/2025)
            $date = \Carbon\Carbon::createFromFormat('d/m/Y', $dateStr);
            // Fix tahun 0025 -> 2025
            if ($date->year < 2000) $date->year += 2000;
        } catch (\Exception $e) {
            try {
                // Coba format d/m/y (01/12/25)
                $date = \Carbon\Carbon::createFromFormat('d/m/y', $dateStr);
            } catch (\Exception $ex) {
                // Fallback hari ini
                return now();
            }
        }
        return $date->format('Y-m-d') . ' ' . now()->format('H:i:s');
    }
}