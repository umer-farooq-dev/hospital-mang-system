<a href="{{(url('medicines'.'/'. $row->id .'/edit'))}}" title="<?php echo __('messages.common.edit') ?>"
   class=" btn px-1 text-primary fs-3 ps-0">
                <i class="fa-solid fa-pen-to-square"></i>
</a>
@canroute('medicines.toggle-active')
<form method="POST" action="{{ route('medicines.toggle-active', $row->id) }}" class="d-inline">
    @csrf
    <button type="submit" class="btn px-1 fs-3 ps-0 {{ $row->is_active ? 'text-warning' : 'text-success' }}"
            title="{{ $row->is_active ? __('messages.medicine.deactivate_hint') : __('messages.medicine.activate') }}">
        <i class="fa-solid {{ $row->is_active ? 'fa-eye-slash' : 'fa-eye' }}"></i>
    </button>
</form>
@endcanroute
<a href="javascript:void(0)" title="<?php echo __('messages.common.delete') ?>" data-id="{{$row->id}}" wire:key="{{$row->id}}"
   class="deleteMedicineBtn  btn px-1 text-danger fs-3 ps-0">
                  <i class="fa-solid fa-trash"></i>
</a>
