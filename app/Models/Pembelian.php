<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Pembelian extends Model
{
    use HasFactory;

    protected $table = 'pembelian';

    protected $guarded = [];

    // 🔥 Generate kode faktur pembelian
    public static function getKodeFakturBeli()
    {
        $sql = "SELECT IFNULL(MAX(no_faktur_beli), 'B-0000000') as no_faktur_beli FROM pembelian";
        $kode = DB::select($sql);

        foreach ($kode as $k) {
            $kd = $k->no_faktur_beli;
        }

        $noawal = substr($kd, -7);
        $noakhir = $noawal + 1;
        $noakhir = 'B-' . str_pad($noakhir, 7, "0", STR_PAD_LEFT);

        return $noakhir;
    }

    // 🔗 Relasi ke vendor
    public function vendor()
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    // 🔗 Relasi ke detail pembelian
    public function detailPembelian()
    {
        return $this->hasMany(DetailPembelian::class, 'pembelian_id');
    }
}