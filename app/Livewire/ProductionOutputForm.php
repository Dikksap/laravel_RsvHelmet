<?php

namespace App\Livewire;

use App\Models\Division;
use App\Models\InventoryMovement;
use App\Models\Item;
use App\Services\ProductionOutputService;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.public')]
#[Title('Catat Hasil Produksi')]
class ProductionOutputForm extends Component
{
    public string $recorder_name = '';

    public string $division_id = '';

    public string $occurred_at = '';

    public string $note = '';

    public string $website = '';

    public bool $submitted = false;

    /**
     * @var array<int, string>
     */
    #[Locked]
    public array $submittedMovementIds = [];

    public int $nextLineKey = 1;

    /**
     * @var array<int, array{key: int, item_id: string, item_query: string, quantity: string, consume_materials: bool}>
     */
    public array $lines = [];

    private ?string $resolvedDivisionName = null;

    public function mount(): void
    {
        $this->occurred_at = now()->format('Y-m-d\TH:i');
        $this->addLine();
    }

    /**
     * Divisi hanya menentukan gudang material, gudang hasil, dan batch dari
     * Pengaturan Produksi, bukan daftar barang. Baris yang sudah diisi tetap
     * dipertahankan; hanya ringkasan pengaturan yang ikut berubah.
     */
    public function updatedDivisionId(): void
    {
        $this->resolvedDivisionName = null;

        $this->resetValidation();
    }

    public function addLine(): void
    {
        $this->lines[] = [
            'key' => $this->nextLineKey++,
            'item_id' => '',
            'item_query' => '',
            'quantity' => '',
            'consume_materials' => true,
        ];
    }

    public function removeLine(int $index): void
    {
        unset($this->lines[$index]);

        $this->lines = array_values($this->lines);

        if ($this->lines === []) {
            $this->addLine();
        }
    }

    public function selectItem(int $index, string $itemId): void
    {
        if (! isset($this->lines[$index])) {
            return;
        }

        $this->lines[$index]['item_id'] = $itemId;
        $this->lines[$index]['item_query'] = '';

        $this->resetValidation("lines.$index.item_id");
        $this->resetValidation("lines.$index.item_query");
    }

    public function clearSelectedItem(int $index): void
    {
        if (! isset($this->lines[$index])) {
            return;
        }

        $this->lines[$index]['item_id'] = '';
    }

    public function submit(): void
    {
        $this->withValidator(function (Validator $validator): void {
            $validator->after(function (Validator $validator): void {
                $seen = [];

                foreach ($this->lines as $index => $line) {
                    $itemId = (string) ($line['item_id'] ?? '');

                    if ($itemId === '') {
                        continue;
                    }

                    if (isset($seen[$itemId])) {
                        $validator->errors()->add("lines.$index.item_id", 'Barang yang sama tidak boleh dicatat dua kali.');

                        continue;
                    }

                    $seen[$itemId] = true;

                    if ($this->divisionId() === null) {
                        continue;
                    }

                    $missing = $this->missingSettingLabels(
                        $this->divisionId(),
                        (bool) ($line['consume_materials'] ?? true),
                    );

                    if ($missing !== []) {
                        $validator->errors()->add(
                            "lines.$index.item_id",
                            'Pengaturan produksi divisi '.$this->divisionName().' belum lengkap: '
                                .implode(', ', $missing).'. Lengkapi di Pengaturan Produksi.',
                        );
                    }
                }
            });
        })->validate();

        $recordedIds = [];

        DB::transaction(function () use (&$recordedIds): void {
            foreach ($this->lines as $index => $line) {
                try {
                    $movement = app(ProductionOutputService::class)->record(
                        $this->divisionId(),
                        (string) $line['item_id'],
                        (float) $line['quantity'],
                        $this->occurred_at,
                        $this->composeNote(),
                        (bool) ($line['consume_materials'] ?? true),
                    );
                } catch (ValidationException $exception) {
                    throw $this->wrapLineErrors($index, $exception);
                }

                $recordedIds[] = $movement->getKey();
            }
        });

        $this->submitted = true;
        $this->submittedMovementIds = $recordedIds;

        $this->resetValidation();
    }

    public function createAnother(): void
    {
        $this->reset([
            'recorder_name',
            'note',
            'website',
            'lines',
            'submitted',
            'submittedMovementIds',
        ]);

        $this->occurred_at = now()->format('Y-m-d\TH:i');
        $this->addLine();
        $this->resetValidation();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'recorder_name' => ['required', 'string', 'max:100'],
            'division_id' => ['required', 'integer', Rule::exists('divisions', 'id')->where('is_active', true)],
            'occurred_at' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:1000'],
            'website' => ['nullable', 'max:0'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.item_id' => ['required', 'string', $this->recordableItemRule()],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0'],
            'lines.*.consume_materials' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'recorder_name.required' => 'Nama pencatat wajib diisi.',
            'recorder_name.max' => 'Nama pencatat maksimal 100 karakter.',
            'division_id.required' => 'Divisi wajib dipilih.',
            'division_id.integer' => 'Divisi yang dipilih tidak valid.',
            'division_id.exists' => 'Divisi yang dipilih tidak valid.',
            'occurred_at.required' => 'Tanggal & waktu wajib diisi.',
            'occurred_at.date' => 'Tanggal & waktu tidak valid.',
            'note.max' => 'Catatan maksimal 1000 karakter.',
            'lines.required' => 'Tambahkan minimal satu barang.',
            'lines.min' => 'Tambahkan minimal satu barang.',
            'lines.*.item_id.required' => 'Barang wajib dipilih.',
            'lines.*.quantity.required' => 'Jumlah wajib diisi.',
            'lines.*.quantity.numeric' => 'Jumlah harus berupa angka.',
            'lines.*.quantity.gt' => 'Jumlah harus lebih dari 0.',
        ];
    }

    public function render(): View
    {
        $items = $this->selectedItems();

        $searchResults = [];

        foreach ($this->lines as $index => $line) {
            if (filled($line['item_id'] ?? null) || blank($line['item_query'] ?? null)) {
                continue;
            }

            $searchResults[$index] = $this->searchItems($line['item_query']);
        }

        $previews = [];

        foreach ($this->lines as $index => $line) {
            if (blank($line['item_id'] ?? null)) {
                continue;
            }

            $previews[$index] = $this->linePreview(
                $items->firstWhere('id', $line['item_id']),
                (float) ($line['quantity'] ?? 0),
                (bool) ($line['consume_materials'] ?? true),
            );
        }

        $recordedMovements = $this->submitted
            ? InventoryMovement::query()
                ->with(['item.baseUom', 'warehouse', 'productionBatch'])
                ->withCount('childMovements')
                ->whereKey($this->submittedMovementIds)
                ->get()
            : collect();

        return view('livewire.production-output-form', [
            'items' => $items,
            'divisions' => Division::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
            'divisionName' => $this->divisionName(),
            'searchResults' => $searchResults,
            'previews' => $previews,
            'recordedMovements' => $recordedMovements,
        ]);
    }

    /**
     * Barang yang sedang dipilih pada baris form, dipakai untuk ringkasan baris.
     *
     * @return Collection<int, Item>
     */
    private function selectedItems(): Collection
    {
        $itemIds = collect($this->lines)
            ->pluck('item_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($itemIds === []) {
            return new Collection;
        }

        return Item::query()
            ->whereKey($itemIds)
            ->with(['baseUom:id,code', 'division:id,name'])
            ->get();
    }

    /**
     * Barang hasil produksi tidak dibatasi divisi: item milik divisi lain bisa
     * diproduksi oleh divisi yang dipilih (mis. semi material untuk Assembly
     * dibuat oleh Pre Assembly).
     *
     * @return Collection<int, Item>
     */
    private function searchItems(string $term): Collection
    {
        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($term));

        return app(ProductionOutputService::class)
            ->itemsWithCompositionQuery()
            ->where('items.is_active', true)
            ->with(['baseUom:id,code', 'division:id,name'])
            ->where(function (Builder $query) use ($escaped): void {
                $query->where('item_name', 'like', "%{$escaped}%")
                    ->orWhere('item_code', 'like', "%{$escaped}%");
            })
            ->orderBy('item_name')
            ->limit(10)
            ->get();
    }

    private function recordableItemRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (blank($value)) {
                $fail('Barang wajib dipilih.');

                return;
            }

            $exists = app(ProductionOutputService::class)
                ->itemsWithCompositionQuery()
                ->where('items.is_active', true)
                ->whereKey($value)
                ->exists();

            if (! $exists) {
                $fail('Barang tidak tersedia. Hanya barang aktif yang memiliki komposisi aktif yang bisa dicatat.');
            }
        };
    }

    private function divisionId(): ?int
    {
        return filled($this->division_id) ? (int) $this->division_id : null;
    }

    private function divisionName(): string
    {
        $divisionId = $this->divisionId();

        if ($divisionId === null) {
            return 'tanpa divisi';
        }

        return $this->resolvedDivisionName ??= Division::query()
            ->whereKey($divisionId)
            ->value('name') ?? 'tanpa divisi';
    }

    private function composeNote(): string
    {
        $base = 'Dicatat oleh '.$this->recorder_name.' via form publik';

        return filled($this->note) ? $base."\n".$this->note : $base;
    }

    /**
     * @return array<int, string>
     */
    private function missingSettingLabels(?int $divisionId, bool $consumeMaterials): array
    {
        $setting = app(ProductionOutputService::class)->effectiveSetting($divisionId);

        $missing = [];

        if ($setting['output_warehouse_id'] === null) {
            $missing[] = 'gudang hasil';
        }

        if ($setting['production_batch_id'] === null) {
            $missing[] = 'batch';
        }

        if ($consumeMaterials && $setting['material_warehouse_id'] === null) {
            $missing[] = 'gudang material';
        }

        return $missing;
    }

    /**
     * @return array{division: string, output_warehouse: string|null, material_warehouse: string|null, batch: string|null, consume: bool, unit: string|null, missing: array<int, string>, materials: array<int, array{code: string, name: string, required: float, on_hand: float, shortage: float}>}
     */
    private function linePreview(?Item $item, float $quantity, bool $consumeMaterials): array
    {
        $divisionId = $this->divisionId();

        $setting = app(ProductionOutputService::class)->effectiveSetting($divisionId);

        $missing = $this->missingSettingLabels($divisionId, $consumeMaterials);

        $materials = [];

        if ($consumeMaterials && $item !== null && $quantity > 0 && $setting['material_warehouse_id'] !== null) {
            $materials = app(ProductionOutputService::class)->materialPreview(
                $item,
                $quantity,
                $setting['material_warehouse_id'],
            );
        }

        return [
            'division' => $this->divisionName(),
            'output_warehouse' => $setting['output_warehouse_name'],
            'material_warehouse' => $setting['material_warehouse_name'],
            'batch' => $setting['production_batch_code'],
            'consume' => $consumeMaterials,
            'unit' => $item?->baseUom?->code,
            'missing' => $missing,
            'materials' => $materials,
        ];
    }

    private function wrapLineErrors(int $index, ValidationException $exception): ValidationException
    {
        $messages = [];

        foreach ($exception->errors() as $key => $list) {
            $field = $key === 'quantity' ? 'quantity' : 'item_id';

            foreach ($list as $message) {
                $messages["lines.{$index}.{$field}"][] = $message;
            }
        }

        if ($messages === []) {
            $messages["lines.{$index}.item_id"] = ['Baris ini gagal dicatat.'];
        }

        return ValidationException::withMessages($messages);
    }
}
