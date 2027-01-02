// Exam request form: the patient's payers, then a live price and payer/patient split of the chosen exams.
function refreshExamQuote () {
    let form = $('#examOrderForm');
    if (!form.length) {
        return;
    }
    $.get(form.data('quote-url'), form.serialize(), function (result) {
        $('#examQuote').html(result.data.html);
    });
}

function loadExamPayers () {
    let select = $('#examPolicyId');
    let patientId = $('#examPatientId').val();
    // another patient: reload with the patient's discharged stays (forgotten act, supplementary invoice)
    let form = $('#examOrderForm');
    if (patientId && String(form.data('patient') || '') !== String(patientId) && form.data('create-url')) {
        window.location = form.data('create-url') + '?patient_id=' + patientId;
        return;
    }
    select.find('option:not(:first)').remove();
    if (!patientId) {
        refreshExamQuote();
        return;
    }
    $.get(select.data('url'), { patient_id: patientId }, function (result) {
        result.data.forEach(function (policy) {
            select.append($('<option>', { value: policy.id, text: policy.label }).attr('data-price-list', policy.price_list_id || ''));
        });
        let preferred = result.data.find((p) => p.default);
        select.val(preferred ? String(preferred.id) : '').trigger('change');
    });
}

listenChange('#examPatientId', loadExamPayers);

listenChange('#examPolicyId', function () {
    let list = $(this).find('option:selected').data('price-list');
    if (list) {
        $('#examPriceListId').val(String(list)).trigger('change.select2');
    }
    refreshExamQuote();
});

listenChange('#examPriceListId, #examDoctorId, #examTests, #examVoucher, #examCeiling, #examComplement, .exam-line-ceiling, .exam-line-qty, .exam-line-reduction', refreshExamQuote);

document.addEventListener('DOMContentLoaded', function () {
    if ($('#examPatientId').val()) {
        loadExamPayers();
    }
});
