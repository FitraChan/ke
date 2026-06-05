<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\LogModel;
use App\Models\BayarIpaymu;
use App\Models\MahasiswaMbcModel;
use Illuminate\Support\Facades\Http;


use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;


class IpaymuOrderController extends Controller
{

    public function index(Request $request)
    {
        $data = BayarIpaymu::with(['detailBayar','mahasiswa'])->orderBy('id', 'DESC')->get();

        //  $data = $itemBayar->orderBy('id','DESC')->get();
        if ($request->ajax()) {
        return datatables()->of($data)
            ->addIndexColumn()
            ->addColumn('action', function ($data) {

    if ($data->sts_bayar == 1) {
        return '';
    }
            return '
            <button class="btn btn-danger" onclick="confirm_export('.$data->id.')">
               Export
            </button>
            ';
            })            
            ->make(true);
        }
        return view('livewire.ipaymu', compact('data'));
    }


      public function simpan_ipaymu(Request $request)
    {
        try {
    
            $va     = '0000007864357063';
            $apiKey = 'SANDBOX18AEF286-79CD-44C6-8764-2C89B94C7872';
            $url    = 'https://sandbox.ipaymu.com/api/v2/payment';
    
            $referenceId = 'INV-' . time();
            $userId      = auth()->id();
    
          //  $nominal = (int) preg_replace('/[^0-9]/', '', $request->nominal);

        $str = preg_replace('/[^0-9 -]/', '', $request->nominal);
        $nominal = substr($str, 0, -2);
    
            DB::beginTransaction();
    
            /** =====================
             * SIMPAN DATA BAYAR
             * ===================== */
            $orderId = DB::table('tb_ipaymu_bayar')->insertGetId([
                'nim'         => $request->nim,
                'id_tahun'    => date('Y'),
                'id_bulan'    => date('m'),
                'tgl_bayar'   => $request->tgl_trans ?? now(),
                'id_kasir'    => $userId,
                'via'         => 4,
                'sts_bayar'   => 2, // pending
                'no_kwitansi' => $request->no_kwitansi,
                'keterangan'  => $request->comments,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
    
            DB::table('tb_ipaymu_det_bayar')->insert([
                'id_bayar' => $orderId,
                'nama_item'=> $request->item,
                'jml_bayar'=> $nominal,
                'id_user'  => $userId,
            ]);
    
            /** =====================
             * AMBIL DATA MAHASISWA
             * ===================== */
            $mhs = MahasiswaMbcModel::where('str_nim', $request->nim)->first();
    
            if (!$mhs) {
                DB::rollBack();
                return back()->with('error', 'Mahasiswa tidak ditemukan');
            }
    
            /** =====================
             * DATA IPAYMU
             * ===================== */
            $data = [
                'buyerName'  => $mhs->str_nm_mhs,
                'buyerPhone'=> $mhs->str_hp_mhs,
                'buyerEmail'=> $mhs->str_imel_mhs,
                'amount'    => (int)$nominal,
                'referenceId'=> $referenceId,
                'product'   => [$request->item],
                'qty'       => [1],
                'price'     => [(int)$nominal],
                'notifyUrl' => route('pembayaranKuliah.notify'),
                'returnUrl' => route('pembayaranKuliah.success'),
                'cancelUrl' => route('pembayaranKuliah.cancel'),
            ];

         
    
            $timestamp   = now()->setTimezone('Asia/Jakarta')->format('YmdHis');
            $body        = json_encode($data, JSON_UNESCAPED_SLASHES);
            $bodyHash    = strtolower(hash('sha256', $body));
            $stringToSign= "POST:{$va}:{$bodyHash}:{$apiKey}";
            $signature   = hash_hmac('sha256', $stringToSign, $apiKey);
    
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'signature'    => $signature,
                'va'           => $va,
                'timestamp'    => $timestamp,
            ])->post($url, $data);
    
            /** =====================
             * CEK RESPONSE IPAYMU
             * ===================== */
            if (!$response->successful() || !isset($response['Data']['Url'])) {
                DB::rollBack();
                 $errorMessage = $response['Message']
                ?? $response['message']
                ?? $response->body()
                ?? 'Gagal membuat transaksi iPaymu';
//return $errorMessage;
    return back()->with('error', $errorMessage);
            }
    
            DB::table('tb_ipaymu_transaction')->insert([
                'id_bayar'        => $orderId,
                'ipaymu_ref'      => $referenceId,
                'amount'          => (int)$nominal,
                'payment_url'     => $response['Data']['Url'],
                'session_id'      => $response['Data']['SessionID'] ?? null,
                'ipaymu_response' => json_encode($response['Data']),
                'status'          => 'pending',
                'created_at'      => now(),
            ]);
    
            // LogPembayaran::create([
            //     'user_id' => $userId,
            //     'judul'   => 'Tambah pembayaran iPaymu',
            //     'text'    => json_encode($response['Data']),
            // ]);
    
            DB::commit();
    
            return redirect($response['Data']['Url']);
    
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage());
        }
    }


     function successPembayaranKuliah() {
      
            return redirect()->route('pembayaranKuliah.index')->with('success', 'pembayaran Berhasil');
        
        
    }

    function cancelPembayaranKuliah($pendaftar) {
       
            return redirect()->route('pembayaranKuliah.index');
        
        
    }
    
    public function notifyPembayaranKuliah(Request $request)
    {
        // Simpan semua payload dari iPaymu (penting untuk audit)
       
        $referenceId = $request->reference_id;
        $status      = $request->status;
       
    
        // VALIDASI STATUS
        if ($status === 'berhasil' || $status === 'success') {
            // Update tabel pembayaran
           DB::table('tb_ipaymu_transaction')
                ->where('ipaymu_ref', $referenceId)
                ->update([
                    'status'           => $status,
                    'ipaymu_response' => json_encode($request->all()),
                   // 'amount'
                    'paid_at'          => now(),
                    'updated_at'       => now()
                ]);

    
            return response()->json(['message' => 'OK'], 200);
        }
    
        return response()->json(['message' => 'IGNORED'], 200);
    }

}
