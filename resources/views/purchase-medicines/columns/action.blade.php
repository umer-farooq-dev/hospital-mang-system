<div class="d-flex justify-content-center align-items-center pb-md-2">
    @if ($row->validated_at === null)
        @canroute('medicine-purchase.validate')
            <form method="POST" action="{{ route('medicine-purchase.validate', $row->id) }}" class="me-2">
                @csrf
                <button type="submit" class="btn btn-sm btn-warning text-nowrap">{{ __('messages.stock_entry.validate') }}</button>
            </form>
        @else
            <span class="badge bg-light-warning text-warning me-2 text-nowrap">{{ __('messages.stock_entry.pending') }}</span>
        @endcanroute
    @endif
    <a href="{{ route('medicine-purchase.show', [$row->id]) }}" class='btn px-2 text-primary fs-3 ps-0'>
        <i class="fas fa-eye text-success"></i>
    </a>
    <a title="<?php echo __('messages.common.delete'); ?>" data-id="{{ $row->id }}" class="purchaseMedicineDelete btn px-2 text-danger fs-3 ps-0">
        <i class="fa-solid fa-trash"></i>
    </a>
</div>
