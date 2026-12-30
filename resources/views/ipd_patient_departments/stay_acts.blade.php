@php
    $stayChoices = \App\Repositories\IpdBillRepository::stayChoices();
    $stayTicked = \App\Repositories\IpdBillRepository::stayChargesFor($ipdPatientDepartment)->pluck('id')->all();
    $stayCanEdit = ! $ipdPatientDepartment->bill_status && canAccessRoute('ipd.patient.stay-acts');
@endphp
@if ($stayChoices->isNotEmpty())
    <div class="card mb-5">
        <div class="card-body py-5">
            <form method="POST" action="{{ route('ipd.patient.stay-acts', $ipdPatientDepartment->id) }}">
                @csrf
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
                    <div>
                        <h3 class="mb-1 fs-5">{{ __('messages.ipd_daily.stay_acts_title') }}</h3>
                        <div class="text-muted fs-7">{{ $stayCanEdit ? __('messages.ipd_daily.stay_acts_hint') : ($ipdPatientDepartment->bill_status ? __('messages.ipd_daily.stay_acts_locked') : '') }}</div>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-6">
                    @foreach ($stayChoices as $charge)
                        <label class="form-check form-check-custom form-check-solid align-items-center">
                            <input class="form-check-input stay-act-box" type="checkbox" name="stay_charge_ids[]" value="{{ $charge->id }}"
                                {{ in_array($charge->id, $stayTicked) ? 'checked' : '' }} {{ $stayCanEdit ? '' : 'disabled' }}>
                            <span class="form-check-label text-gray-800">{{ $charge->code }}</span>
                        </label>
                    @endforeach
                </div>
            </form>
        </div>
    </div>
    @if ($stayCanEdit)
        <script>
            // a tick is saved at once; the page then reloads on this tab so the bill shows the act
            (function () {
                if (sessionStorage.getItem('ipdShowTab')) {
                    const tab = document.querySelector('button[data-bs-target="' + sessionStorage.getItem('ipdShowTab') + '"]');
                    sessionStorage.removeItem('ipdShowTab');
                    if (tab) { setTimeout(function () { tab.click(); }, 50); }
                }
                document.querySelectorAll('.stay-act-box').forEach(function (box) {
                    box.addEventListener('change', function () {
                        const form = box.form;
                        const data = new FormData(form); // read before the boxes are disabled (disabled ones are not sent)
                        form.querySelectorAll('.stay-act-box').forEach(function (b) { b.disabled = true; });
                        fetch(form.action, {method: 'POST', headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}, body: data})
                            .then(function (r) { return r.json().then(function (j) { return {ok: r.ok, j: j}; }); })
                            .then(function (res) {
                                if (!res.ok) { throw new Error(res.j.message || ''); }
                                displaySuccessMessage(res.j.message);
                                sessionStorage.setItem('ipdShowTab', '#ipdCharges');
                                setTimeout(function () { window.location.reload(); }, 600);
                            })
                            .catch(function (e) {
                                displayErrorMessage(e.message || 'Erreur');
                                box.checked = !box.checked;
                                form.querySelectorAll('.stay-act-box').forEach(function (b) { b.disabled = false; });
                            });
                    });
                });
            })();
        </script>
    @endif
@endif
