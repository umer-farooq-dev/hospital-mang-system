{{-- Shown when a staff account becomes a doctor: his service, speciality and consultation fee --}}
@php($roleUser = $roleUser ?? null)
@if ($roleUser && \App\Utils\AccessRole::baseRole($roleUser) !== 'Doctor')
    <div class="col-12 d-none" id="becomeDoctor">
        <div class="alert alert-info py-3 mb-4">{{ __('messages.access_role.become_doctor') }}</div>
        <div class="row">
            <div class="col-md-4 mb-5">
                <label class="form-label required">{{ __('messages.access_role.doctor_department') }}:</label>
                {{ Form::select('doctor_department_id', \App\Models\DoctorDepartment::orderBy('title')->pluck('title', 'id'), null, ['class' => 'form-select', 'placeholder' => __('messages.common.choose')]) }}
            </div>
            <div class="col-md-4 mb-5">
                <label class="form-label required">{{ __('messages.access_role.specialist') }}:</label>
                {{ Form::text('specialist', null, ['class' => 'form-control', 'maxlength' => 150, 'placeholder' => __('messages.access_role.specialist_example')]) }}
            </div>
            <div class="col-md-4 mb-5">
                <label class="form-label">{{ __('messages.access_role.opd_charge') }}:</label>
                <div class="input-group">
                    {{ Form::number('opd_charge', null, ['class' => 'form-control', 'min' => 0, 'step' => 1]) }}
                    <span class="input-group-text">{{ getCurrencySymbol() }}</span>
                </div>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const select = document.getElementById('accessRole');
            const box = document.getElementById('becomeDoctor');
            if (!select || !box) {
                return;
            }
            const toggle = () => {
                const doctor = select.options[select.selectedIndex]?.dataset.role === 'Doctor';
                box.classList.toggle('d-none', !doctor);
                box.querySelectorAll('select, input[name="specialist"]').forEach((f) => f.required = doctor);
            };
            $(select).on('change', toggle);
            toggle();
        });
    </script>
@endif
