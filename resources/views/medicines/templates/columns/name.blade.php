<a href="javascript:void(0)" data-id="{{$row->id}}" class="showMedicineBtn text-decoration-none {{ $row->is_active ? '' : 'text-muted' }}" > {{$row->name}} </a>
@unless ($row->is_active)<span class="badge bg-light-danger text-danger ms-1">{{ __('messages.medicine.inactive') }}</span>@endunless
