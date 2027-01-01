<?php

namespace App\Livewire;

use App\Models\Medicine;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Livewire\Attributes\Lazy;

#[Lazy]
class MedicineTable extends LivewireTableComponent
{
    protected $model = Medicine::class;

    public $showButtonOnHeader = true;

    public $buttonComponent = 'medicines.add-button';

    protected $listeners = ['refresh' => '$refresh', 'resetPage'];

    /** Pharmacy section shown: sale or operating (tabs of the page). */
    public string $usage = 'sale';

    /** Products shown: in use (default), switched off, or all. */
    public string $state = 'active';

    public function mount(string $usage = 'sale', string $state = 'active'): void
    {
        $this->usage = in_array($usage, Medicine::USAGES, true) ? $usage : 'sale';
        $this->state = in_array($state, ['active', 'inactive', 'all'], true) ? $state : 'active';
    }

    // public function resetPage($pageName = 'page')
    // {
    //     $rowsPropertyData = $this->getRows()->toArray();
    //     $prevPageNum = $rowsPropertyData['current_page'] - 1;
    //     $prevPageNum = $prevPageNum > 0 ? $prevPageNum : 1;
    //     $pageNum = count($rowsPropertyData['data']) > 0 ? $rowsPropertyData['current_page'] : $prevPageNum;

    //     $this->setPage($pageNum, $pageName);
    // }

    public function placeholder()
    {
        return view('livewire.skeleton_files.common_skeleton');
    }

    public function configure(): void
    {
        $this->setPrimaryKey('id')
            ->setDefaultSort('created_at', 'desc')
            ->setQueryStringStatus(false);
        $this->setTdAttributes(function (Column $column, $row, $columnIndex, $rowIndex) {
            if ($column->isField('name') || $column->isField('selling_price') || $column->isField('buying_price')) {
                return [
                    'class' => 'pt-5',
                ];
            }

            return [];
        });
        $this->setThAttributes(function (Column $column) {
            if ($column->isField('selling_price') || $column->isField('buying_price')) {
                return [
                    // 'class' => 'text-end',
                    'style' => 'padding-right: 1.5rem !important',
                ];
            }

            if ($column->isField('available_quantity')) {
                return [
                    // 'class' => 'd-flex justify-content-center',
                ];
            }

            return [];
        });
    }

    public function columns(): array
    {
        return [
            Column::make(__('messages.medicine.medicine'), 'name')
                ->view('medicines.templates.columns.name')
                ->searchable()
                ->sortable(),
            Column::make(__('messages.medicine.brand'), 'brand.name')
                ->searchable()
                ->sortable(),
            Column::make(__('messages.item.available_quantity'), 'available_quantity')
                ->view('medicines.templates.columns.avalable_quantity')
                ->searchable()
                ->sortable(),
            Column::make(__('messages.medicine.selling_price'), 'selling_price')
                ->view('medicines.templates.columns.selling_price')
                ->searchable()
                ->sortable(),
            Column::make(__('messages.medicine.buying_price'), 'buying_price')
                ->view('medicines.templates.columns.buying_price')
                ->searchable()
                ->sortable(),
            // what the clinic earns on each unit sold (products for sale only)
            Column::make(__('messages.medicine.margin'))
                ->label(fn ($row) => view('medicines.templates.columns.margin', ['row' => $row]))
                ->hideIf($this->usage === 'operating'),
            Column::make(__('messages.common.action'), 'id')->view('medicines.action'),
            Column::make('created_at')->sortable()->hideIf(1),
        ];
    }

    public function builder(): Builder
    {
        /** @var Medicine $query */
        return Medicine::with('category', 'brand')->where('usage', $this->usage)
            ->when($this->state !== 'all', fn ($q) => $q->where('medicines.is_active', $this->state === 'active'))->select('medicines.*');
    }
}
