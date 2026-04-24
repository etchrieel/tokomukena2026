<?php

namespace App\Filament\Resources\PembelianResource\Pages;

use App\Filament\Resources\PembelianResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

// Model
use App\Models\Pembelian;
use App\Models\DetailPembelian;
use App\Models\PembayaranPembelian;
use Filament\Notifications\Notification;

class CreatePembelian extends CreateRecord
{
    protected static string $resource = PembelianResource::class;

    /**
     * Tombol custom di form create
     */
    protected function getFormActions(): array
    {
        return [
            Actions\Action::make('bayar_lunas')
                ->label('Bayar & Lunas')
                ->color('info')
                ->icon('heroicon-m-banknotes')
                ->action(fn () => $this->simpanPembayaranPembelian())
                ->requiresConfirmation()
                ->modalHeading('Konfirmasi Pembayaran Pembelian')
                ->modalDescription('Apakah Anda yakin ingin melunasi pembelian ini?')
                ->modalButton('Ya, Lunasi Sekarang'),

            $this->getCancelFormAction(),
        ];
    }

    /**
     * Proses simpan pembayaran pembelian
     */
    protected function simpanPembayaranPembelian()
    {
        // ambil data pembelian
        $pembelian = $this->record ?? Pembelian::latest()->first();

        if (!$pembelian) {
            Notification::make()
                ->title('Gagal!')
                ->body('Data pembelian tidak ditemukan.')
                ->danger()
                ->send();
            return;
        }

        // simpan pembayaran pembelian
        PembayaranPembelian::create([
            'pembelian_id'     => $pembelian->id,
            'tgl_bayar'        => now(),
            'jenis_pembayaran' => 'transfer',
            'transaction_time' => now(),
            'gross_amount'     => $pembelian->total_bayar,
            'order_id'         => $pembelian->no_faktur_beli,
            'jumlah_bayar'     => $pembelian->total_bayar, // 🔥 INI YANG KURANG
]);

        // update status pembelian
        $pembelian->update([
            'status' => 'lunas',
        ]);

        // notif sukses
        Notification::make()
            ->title('Pembayaran Pembelian Berhasil!')
            ->body('Pembelian sudah dilunasi ke vendor.')
            ->success()
            ->send();

        // redirect ke index
        $this->redirect($this->getResource()::getUrl('index'));
    }
}