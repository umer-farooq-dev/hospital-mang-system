{{-- Software access role of a staff account: its own role or a role made in Rôles et permissions --}}
@php($accessUser = $accessUser ?? null)
@if ($accessUser)
    <div class="row">
        <div class="col-md-6 mb-5">
            <label for="accessRole" class="form-label">{{ __('messages.access_role.label') }}:</label>
            <select name="access_role" id="accessRole" class="form-select">
                @foreach (\App\Utils\AccessRole::options($accessUser) as $roleOption)
                    <option value="{{ $roleOption->id }}" data-role="{{ $roleOption->name }}" @selected((int) $accessUser->department_id === (int) $roleOption->id)>{{ $roleOption->display_name }}</option>
                @endforeach
            </select>
            <div class="form-text">{{ __('messages.access_role.hint') }}</div>
        </div>
        @include('users.doctor_fields', ['roleUser' => $accessUser])
    </div>
@endif
