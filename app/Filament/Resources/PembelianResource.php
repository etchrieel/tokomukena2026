<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PembelianResource\Pages;
use App\Models\Pembelian;
use App\Models\Vendor;
use App\Models\Barang;
use App\Models\DetailPembelian;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

// Components
use Filament\Forms\Components\Wizard;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;

use Illuminate\Support\Facades\DB;

class PembelianResource extends Resource
{
    protected static ?string $model = Pembelian::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?string $navigationLabel = 'Pembelian';

    protected static ?string $navigationGroup = 'Transaksi';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([

                Wizard::make([

                    // ================= STEP 1 =================
                    Wizard\Step::make('Faktur')
                        ->schema([

                            TextInput::make('no_faktur_beli')
                                ->label('No Faktur')
                                ->default(fn () => Pembelian::getKodeFakturBeli())
                                ->readonly()
                                ->required(),

                            DatePicker::make('tgl_pembelian')
                                ->default(today())
                                ->required(),

                            Select::make('vendor_id')
                                ->label('Vendor')
                                ->options(Vendor::pluck('nama_vendor', 'id'))
                                ->searchable()
                                ->required(),

                            TextInput::make('total_bayar')
                                ->default(0)
                                ->hidden(),

                            TextInput::make('status')
                                ->default('pesan')
                                ->hidden(),

                        ])->columns(3),

                    // ================= STEP 2 =================
                    Wizard\Step::make('Detail Barang')
                        ->schema([

                            Repeater::make('items')
                                ->relationship('detailPembelian')
                                ->schema([

                                    Select::make('barang_id')
                                        ->label('Barang')
                                        ->options(Barang::pluck('nama_barang', 'id'))
                                        ->required()
                                        ->reactive()
                                        ->afterStateUpdated(function ($state, $set) {
                                            $barang = Barang::find($state);
                                            $set('harga_beli', $barang?->harga_barang ?? 0);
                                        }),

                                    TextInput::make('harga_beli')
                                        ->numeric()
                                        ->readonly()
                                        ->required(),

                                    TextInput::make('jumlah')
                                        ->label('Jumlah')
                                        ->numeric()
                                        ->default(1)
                                        ->reactive()
                                        ->required(),

                                    TextInput::make('subtotal')
                                        ->numeric()
                                        ->disabled()
                                        ->dehydrated()
                                        ->afterStateHydrated(function ($set, $get) {
                                            $set('subtotal', ($get('jumlah') ?? 0) * ($get('harga_beli') ?? 0));
                                        }),

                                ])
                                ->columns(4)
                                ->minItems(1)
                                ->required(),

                            // 🔥 ACTION PROSES
                            Forms\Components\Actions::make([
                                Action::make('Proses')
                                    ->action(function ($get) {

                                        DB::transaction(function () use ($get) {

                                            $pembelian = Pembelian::updateOrCreate(
                                                ['no_faktur_beli' => $get('no_faktur_beli')],
                                                [
                                                    'tgl_pembelian' => $get('tgl_pembelian'),
                                                    'vendor_id' => $get('vendor_id'),
                                                    'status' => 'pesan',
                                                    'total_bayar' => 0,
                                                ]
                                            );

                                            foreach ($get('items') as $item) {

                                                DetailPembelian::updateOrCreate(
                                                    [
                                                        'pembelian_id' => $pembelian->id,
                                                        'barang_id' => $item['barang_id']
                                                    ],
                                                    [
                                                        'harga_beli' => $item['harga_beli'],
                                                        'jumlah' => $item['jumlah'],
                                                        'subtotal' => $item['jumlah'] * $item['harga_beli'],
                                                    ]
                                                );

                                                // 🔥 TAMBAH STOK
                                                $barang = Barang::find($item['barang_id']);
                                                if ($barang) {
                                                    $barang->increment('stok', $item['jumlah']);
                                                }
                                            }

                                            // 🔥 HITUNG TOTAL
                                            $total = DetailPembelian::where('pembelian_id', $pembelian->id)
                                                ->sum(DB::raw('jumlah * harga_beli'));

                                            $pembelian->update([
                                                'total_bayar' => $total
                                            ]);
                                        });
                                    })
                                    ->label('Proses Pembelian')
                                    ->color('success'),
                            ])

                        ]),

                    // ================= STEP 3 =================
                    Wizard\Step::make('Pembayaran')
                        ->schema([
                            Placeholder::make('info')
                                ->content('Pembayaran dilakukan setelah transaksi disimpan'),
                        ]),

                ])

            ]);
    }

    // ================= TABLE =================
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('no_faktur_beli')->label('No Faktur')->searchable(),

                TextColumn::make('vendor.nama_vendor')
                    ->label('Vendor')
                    ->searchable(),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'lunas' => 'success',
                        'pesan' => 'warning',
                        default => 'gray',
                    }),

                TextColumn::make('total_bayar')
                    ->label('Total')
                    ->formatStateUsing(fn ($state) => rupiah($state))
                    ->alignEnd(),

                TextColumn::make('created_at')->dateTime()->label('Tanggal'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'pesan' => 'Pesan',
                        'lunas' => 'Lunas',
                    ])
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPembelians::route('/'),
            'create' => Pages\CreatePembelian::route('/create'),
            'edit' => Pages\EditPembelian::route('/{record}/edit'),
        ];
    }
}