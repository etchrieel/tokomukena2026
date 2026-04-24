<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pembelian', function (Blueprint $table) {
            $table->id();
            $table->string('no_faktur_beli')->unique(); // B-00001
            $table->date('tgl_pembelian');
            $table->foreignId('vendor_id')->constrained('vendor')->cascadeOnDelete();
            $table->decimal('total_bayar', 15, 2)->default(0);
            $table->enum('status', ['pesan', 'lunas'])->default('pesan');
            $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pembelian');
    }
};
