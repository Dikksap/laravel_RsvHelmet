<?php

namespace App\Filament\Resources\InventoryMovements\Pages;

use App\Filament\Resources\InventoryMovements\InventoryMovementResource;
use App\Models\InventoryMovement;
use App\Services\StockMovementService;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class EditInventoryMovement extends EditRecord
{
    protected static string $resource = InventoryMovementResource::class;

    protected static ?string $title = 'Edit Batch Transaksi Stok';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail transaksi')
                    ->description('Hanya batch produksi yang dapat diubah. Barang, gudang, jumlah, dan tanggal transaksi tetap.')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('type')
                            ->label('Jenis transaksi')
                            ->formatStateUsing(fn (string $state): string => InventoryMovement::typeOptions()[$state] ?? $state),
                        TextEntry::make('occurred_at')
                            ->label('Tanggal & waktu')
                            ->dateTime(),
                        TextEntry::make('item_id')
                            ->label('Barang')
                            ->state(fn (InventoryMovement $record): string => $record->item
                                ? "{$record->item->item_code} — {$record->item->item_name}"
                                : '—'),
                        TextEntry::make('warehouse_id')
                            ->label('Gudang')
                            ->state(fn (InventoryMovement $record): string => $record->warehouse?->name ?? '—'),
                        TextEntry::make('quantity')
                            ->label('Jumlah')
                            ->numeric(maxDecimalPlaces: 3),
                        TextEntry::make('production_batch_id')
                            ->label('Batch saat ini')
                            ->state(fn (InventoryMovement $record): string => $record->productionBatch?->batch_code ?? 'Tanpa batch'),
                    ]),
                Section::make('Batch produksi')
                    ->schema([
                        Select::make('production_batch_id')
                            ->label('Batch produksi')
                            ->options(fn (): array => InventoryMovementResource::batchOptions($this->getRecord()->production_batch_id))
                            ->searchable()
                            ->placeholder('Tanpa batch')
                            ->helperText('Perubahan batch tidak mengubah jumlah transaksi maupun saldo stok.'),
                    ]),
            ]);
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            app(StockMovementService::class)->updateBatch(
                [$record->getKey()],
                $data['production_batch_id'] ?? null,
            );
        } catch (ValidationException $exception) {
            throw $this->prefixFormErrorKeys($exception);
        }

        return $record->refresh();
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Batch transaksi diperbarui';
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    private function prefixFormErrorKeys(ValidationException $exception): ValidationException
    {
        $prefix = $this->form->getStatePath();

        if (blank($prefix)) {
            return $exception;
        }

        $errors = collect($exception->errors())
            ->mapWithKeys(fn (array $messages, string $key): array => [
                str_starts_with($key, "{$prefix}.") ? $key : "{$prefix}.{$key}" => $messages,
            ])
            ->all();

        return ValidationException::withMessages($errors);
    }
}
