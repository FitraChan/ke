<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IpaymuCallbackController extends Controller
{
    public function export_pembayaran(Request $request,$id)
    {
        // 1️⃣ Validasi signature (WAJIB)
        // if (!$this->validSignature($request)) {
        //     return response()->json(['message' => 'Invalid signature'], 403);
        // }

        $trx =0;

        $ref    = $request->reference_id;
        $status = $request->status;
        $amount = (int) $request->amount;

        // $trx = DB::table('tb_ipaymu_transaction')
        //     ->where('ipaymu_ref', $ref)
        //     ->first();

        // if (!$trx) {
        //     return response()->json(['message' => 'Transaction not found'], 404);
        // }

        // // 2️⃣ Idempotency
        // if ($trx->status === 'success') {
        //     return response()->json(['message' => 'Already processed']);
        // }

        // // 3️⃣ Validasi nominal
        // if ($trx->amount !== $amount) {
        //     return response()->json(['message' => 'Amount mismatch'], 400);
        // }

        DB::transaction(function () use ($trx, $status, $request,$id) {

            // 4️⃣ Update transaksi gateway
            DB::table('tb_ipaymu_transaction')
                ->where('id_bayar', $id)
                ->update([
                    'status'           => $status,
                    'callback_payload' => json_encode($request->all()),
                    'paid_at'          => now(),
                    'updated_at'       => now()
                ]);

            if ($status !== 'success') {
                return;
            }

            // 5️⃣ Ambil order + detail
            $order = DB::table('tb_ipaymu_bayar')->where('id', $id)->first();
            $details = DB::table('tb_ipaymu_det_bayar')
                ->where('id_bayar', $order->id)
                ->get();

            // 6️⃣ Insert tb_bayar (FINAL)
            $idBayar = DB::table('tb_bayar')->insertGetId([
                'id_tahun'     => date('Y'),
                'id_bulan'     => date('m'),
                'tgl_bayar'    => now(),
                'jam_bayar'    => now()->format('H:i:s'),
                'nim'          => $order->nim,
                'tot_bayar'    => $order->tot_bayar,
                'tot_kwajiban' => $order->total_tagihan,
                'via'          => 4,
               // 'sts_bayar'    => 1,
                //'sts_trans'    => 1,
                'keterangan'   => 'Pembayaran via iPaymu',
                'created_at'   => now()
            ]);

            // 7️⃣ Insert tb_det_bayar
            foreach ($details as $d) {
                DB::table('tb_det_bayar')->insert([
                    'id_bayar'        => $idBayar,
                    'id_item'         => $d->id_item,
                    //'id_cicilan'      => $d->id_cicilan,
                    'kwajiban_bayar'  => $d->kwajiban_bayar,
                    'potongan'        => $d->potongan,
                    'jml_bayar'       => $d->jml_bayar,
                    'sisa_bayar'      => $d->sisa_bayar,
                    'keterangan'      => 'iPaymu',
                    'id_user'         => $order->id_user
                ]);
            }

            // 8️⃣ Update order
            DB::table('tb_ipaymu_order')
                ->where('id', $order->id)
                ->update([
                    'status' => 'success',
                    'updated_at' => now()
                ]);
        });

        return response()->json(['message' => 'OK']);
    }

    private function validSignature(Request $request): bool
    {
        $signature = $request->header('signature');
        $body = $request->getContent();
        $key  = config('services.ipaymu.key');

        return hash_equals(
            hash_hmac('sha256', $body, $key),
            $signature
        );
    }
}
