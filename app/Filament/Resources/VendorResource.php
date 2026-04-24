<?php

namespace App\Filament\Resources;

use App\Filament\Resources\VendorResource\Pages;
use App\Models\Vendor;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

// components
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;

class VendorResource extends Resource
{
    protected static ?string $model = Vendor::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-storefront';

    protected static ?string $navigationLabel = 'Vendor';

    protected static ?string $navigationGroup = 'Masterdata';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([

                TextInput::make('kode_vendor')
                    ->default(fn () => Vendor::getKodeVendor())
                    ->label('Kode Vendor')
                    ->required()
                    ->readonly(),

                TextInput::make('nama_vendor')
                    ->required()
                    ->placeholder('Masukkan nama vendor'),

                TextInput::make('alamat')
                    ->placeholder('Masukkan alamat vendor'),

                TextInput::make('telepon')
                    ->placeholder('Masukkan nomor telepon')
                    ->tel(),

                TextInput::make('email')
                    ->email()
                    ->placeholder('Masukkan email vendor'),

            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kode_vendor'),
                TextColumn::make('nama_vendor')->searchable(),
                TextColumn::make('alamat')->limit(30),
                TextColumn::make('telepon'),
                TextColumn::make('email'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            // nanti bisa tambahin relation manager pembelian
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVendors::route('/'),
            'create' => Pages\CreateVendor::route('/create'),
            'edit' => Pages\EditVendor::route('/{record}/edit'),
        ];
    }
}