<?php

namespace App\Filament\Resources\VendorResource\Pages;

use App\Filament\Resources\VendorResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateVendor extends CreateRecord
{
    protected static string $resource = VendorResource::class;

    protected function afterCreate(): void
    {
        $vendor = $this->record;

        // OPTIONAL: Kirim notifikasi WhatsApp ke vendor (kalau mau)
        if ($vendor->telepon) {

            $nomorWa = preg_replace('/[^0-9]/', '', $vendor->telepon);

            $pesan = "Halo *{$vendor->nama_vendor}*,\n\n" .
                     "Data vendor Anda telah berhasil terdaftar di sistem kami.\n\n" .
                     "Terima kasih.";

            // kalau mau aktifin:
            // $wa = app(\App\Http\Controllers\NotificationController::class);
            // $wa->sendMessage($nomorWa, $pesan);
        }
    }
}