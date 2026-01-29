<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ZohoService
{
    protected $clientId;
    protected $clientSecret;
    protected $refreshToken;
    protected $workspace;
    protected $table;
    protected $orgId;

    public function __construct()
    {
        $this->clientId     = env('ZOHO_CLIENT_ID');
        $this->clientSecret = env('ZOHO_CLIENT_SECRET');
        $this->refreshToken = env('ZOHO_REFRESH_TOKEN');
        $this->workspace    = env('ZOHO_WORKSPACE_NAME');
        $this->table        = env('ZOHO_TABLE_NAME');
        $this->orgId        = env('ZOHO_ORG_ID');
    }

    private function getAccessToken()
    {
        // Kita pakai Native cURL juga disini biar konsisten
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://accounts.zoho.com/oauth/v2/token");
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
            'refresh_token' => $this->refreshToken,
            'client_id'     => $this->clientId,
            'client_secret' => $this->clientSecret,
            'grant_type'    => 'refresh_token'
        ]));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        curl_close($ch);

        $data = json_decode($response, true);
        
        if (isset($data['access_token'])) {
            return $data['access_token'];
        }
        
        Log::error('Zoho Token Error: ' . $response);
        return null;
    }

    public function pushTransaction($transaction)
    {
        $accessToken = $this->getAccessToken();
        if (!$accessToken || !$this->orgId) {
            Log::error('Zoho: Gagal dapat Token atau OrgID hilang.');
            return;
        }

        // 1. SIAPKAN DATA (Mapping Kolom)
        // Pastikan Key-nya SAMA PERSIS dengan kolom di Zoho
        $columnData = [
            'Transaction Number' => $transaction->transaction_number,
            'Product Name'       => $transaction->product_name ?? 'Parfum Custom',
            'Qty'                => (string)$transaction->qty,    // Kirim String aman
            'Total'              => (string)$transaction->total,  // Kirim String aman
            'Payment Type'       => $transaction->payment_type ?? '',
            'Date'               => $transaction->created_at->format('Y-m-d H:i:s'),
        ];

        // 2. BUNGKUS KE FORMAT CONFIG
        $configPayload = json_encode([
            'columns' => $columnData
        ]);

        // 3. SIAPKAN REQUEST KE ENDPOINT /rows
        $url = "https://analyticsapi.zoho.com/restapi/v2/workspaces/{$this->workspace}/views/{$this->table}/rows";

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        // Header
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Zoho-oauthtoken ' . $accessToken,
            'ZANALYTICS-ORGID: ' . $this->orgId
        ]);

        // Post Fields (CONFIG=...)
        $postFields = [
            'CONFIG' => $configPayload
        ];
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postFields));

        // 4. EKSEKUSI
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        // 5. LOGGING
        if ($curlError) {
            Log::error("Zoho cURL Error: " . $curlError);
        } elseif ($httpCode >= 200 && $httpCode < 300) {
            Log::info("Zoho Sync SUKSES: " . $transaction->transaction_number);
        } else {
            Log::error("Zoho Sync Gagal (HTTP $httpCode): " . $response);
        }
    }
}