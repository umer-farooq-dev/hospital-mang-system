{{-- Changer de chambre: the patient moves to another bed; the bill prices each bed for its own days --}}
@if (! $ipdPatientDepartment->discharge && ! $ipdPatientDepartment->bill_status && canAccessRoute('ipd.patient.bed.change'))
    @php $freeBeds = \App\Models\Bed::with('bedType')->where('is_available', 1)->orderBy('name')->get()->groupBy(fn ($b) => $b->bedType?->title ?? '—')->sortKeys(); @endphp
    <div class="modal fade" id="changeBedModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                {{ Form::open(['route' => ['ipd.patient.bed.change', $ipdPatientDepartment->id], 'method' => 'post']) }}
                <div class="modal-header">
                    <h3 class="modal-title">{{ __('messages.room_change.button') }}</h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-5 text-muted">
                        {{ __('messages.room_change.current') }} : <span class="fw-bold text-dark">{{ $ipdPatientDepartment->bed?->name }}</span>
                        @if ($ipdPatientDepartment->bed?->bedType) · {{ $ipdPatientDepartment->bed->bedType->title }} @endif
                    </div>
                    <div class="mb-5">
                        {{ Form::label('change_bed_id', __('messages.room_change.new_bed') . ':', ['class' => 'form-label required']) }}
                        <select name="bed_id" id="change_bed_id" class="form-select" required>
                            <option value="">{{ __('messages.room_change.choose_bed') }}</option>
                            @foreach ($freeBeds as $type => $beds)
                                <optgroup label="{{ $type }}">
                                    @foreach ($beds as $bed)
                                        <option value="{{ $bed->id }}" @selected(old('bed_id') == $bed->id)>{{ $bed->name }} · {{ formatMoney($bed->charge) }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        @if ($freeBeds->isEmpty())
                            <div class="form-text text-danger">{{ __('messages.room_change.no_free_bed') }}</div>
                        @endif
                    </div>
                    <div class="mb-3">
                        {{ Form::label('changed_at', __('messages.room_change.changed_at') . ':', ['class' => 'form-label required']) }}
                        <input type="datetime-local" name="changed_at" id="changed_at" class="form-control" required
                               value="{{ old('changed_at', now()->format('Y-m-d\\TH:i')) }}" max="{{ now()->addMinutes(5)->format('Y-m-d\\TH:i') }}">
                    </div>
                    <div class="form-text">{{ __('messages.room_change.hint') }}</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('messages.common.cancel') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('messages.common.save') }}</button>
                </div>
                {{ Form::close() }}
            </div>
        </div>
    </div>
@endif
