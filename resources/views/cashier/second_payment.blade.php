{{-- Pay one receipt with two methods (e.g. 5 000 cash + 5 000 Orange Money): the second method pays this part, the first the rest --}}
<div class="col-12">
    <a href="#" class="fs-7 fw-bold" data-second-toggle onclick="event.preventDefault(); this.classList.add('d-none'); this.nextElementSibling.classList.remove('d-none');">
        <i class="fas fa-plus me-1"></i>{{ __('messages.cashier.second_add') }}
    </a>
    <div class="row g-3 d-none">
        <div class="col-6">
            <label class="form-label">{{ __('messages.cashier.second_method') }}</label>
            <select name="second_method" class="form-select">
                <option value="">—</option>
                @foreach ($methods as $id => $label)
                    <option value="{{ $id }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6">
            <label class="form-label">{{ __('messages.cashier.second_amount') }}</label>
            <input type="number" name="second_amount" min="0" step="1" class="form-control">
        </div>
        <div class="col-12 form-text mt-1">{{ __('messages.cashier.second_hint') }}</div>
    </div>
</div>
