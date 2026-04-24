<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Vendor extends Model
{
    use HasFactory;

    protected $table = 'vendor';

    protected $guarded = [];

    // 🔥 Generate kode vendor otomatis
    public static function getKodeVendor()
    {
        $sql = "SELECT IFNULL(MAX(kode_vendor), 'V-00000') as kode_vendor FROM vendor";
        $kodevendor = DB::select($sql);

        foreach ($kodevendor as $kdvdr) {
            $kd = $kdvdr->kode_vendor;
        }

        $noawal = substr($kd, -5);
        $noakhir = $noawal + 1;
        $noakhir = 'V-' . str_pad($noakhir, 5, "0", STR_PAD_LEFT);

        return $noakhir;
    }

    // 🔗 Relasi ke pembelian (INI YANG BENAR)
    public function pembelian()
    {
        return $this->hasMany(Pembelian::class, 'vendor_id');
    }

    
}