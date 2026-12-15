document.addEventListener('DOMContentLoaded', loadIpdBills)

function loadIpdBills () {

    if (!$('#ipdBillForm').length) {
        return false
    }

    let totalCharges = 0
    let totalPayments = 0
    let grossTotal = 0
    let discountPercent = 0
    let taxPercentage = 0
    let otherCharges = 0
    let netPayabelAmount = 0
    let totalDiscount = 0
    let totalTax = 0
    let bedCharge = 0

    if ($('#showIpdBillStatus').val() == 1) {
        $(' #discountPercent, #taxPercentage,#otherCharges ').
            prop('disabled', true)
    }
    calculateIpdBill()
    // if (grossTotal <= 0) {
    //     $('#grossTotal').text(0)
    //     $(' #discountPercent, #taxPercentage,#otherCharges ').
    //         prop('disabled', false)
    // }

}

listenKeyup('#discountPercent, #taxPercentage, #otherCharges'
    , function () {
        if (this.id == 'discountPercent' || this.id == 'taxPercentage') {
            if (parseInt(removeCommas($(this).val())) > 100) {
                $(this).val(100)
            }
        }
        calculateIpdBill()
    })
listenSubmit('#ipdBillForm', function (e) {
    e.preventDefault()
    $(' #discountPercent, #taxPercentage,#otherCharges').
        prop('disabled', false)
    screenLock()
    $('#saveIpdBillbtn').attr('disabled', true)
    let loadingButton = jQuery(this).find('#saveIpdBillbtn')
    loadingButton.button('loading')

    calculateIpdBill()
    let formData = new FormData($(this)[0])
    formData.append('total_charges', totalCharges)
    formData.append('total_payments', totalPayments)
    formData.append('bed_charge', bedCharge)
    formData.append('gross_total', grossTotal)
    formData.append('other_charges', otherCharges)
    formData.append('net_payable_amount', finalNetPayabelAmount)

    $.ajax({
        url: $('#showIpdBillSaveUrl').val(),
        type: 'POST',
        dataType: 'json',
        data: formData,
        processData: false,
        contentType: false,
        success: function (result) {
            // after the reload, come back on the bill tab and say it is done (the toast alone was lost)
            sessionStorage.setItem('ipdBillSaved', result.message)
            window.location.hash = 'ipdBill'
            window.location.reload()
        },
        error: function (result) {
            UnprocessableInputError(result)
            $('#saveIpdBillbtn').attr('disabled', false)
        },
        complete: function () {
            screenUnLock()
            loadingButton.button('reset')
        },
    })

})

function removeCurrencySymbol(amount) {
    var result = amount.replace(/\D/g, '');
    return parseInt(result);
}

function calculateIpdBill() {
    var currentCurrency = $(".currentCurrency").val();

    // totalCharges = removeCurrencySymbol($('#totalCharges').text());
    // totalPayments = removeCurrencySymbol($('#totalPayments').text());
    // grossTotal = removeCurrencySymbol($('#grossTotal').text());

    discountPercent = removeCurrencySymbol($('#discountPercent').val());
    taxPercentage = removeCurrencySymbol($('#taxPercentage').val());
    otherCharges = removeCurrencySymbol($('#otherCharges').val());

    // bedCharge = removeCurrencySymbol($('#bedCharge').text());

    totalCharges = $('#totalCharges').data('amount');
    totalPayments = $('#totalPayments').data('amount');
    grossTotal = $('#grossTotal').data('amount');
    bedCharge = $('#bedCharge').data('amount');


    discountPercent = (isNaN(discountPercent)) ? 0 : discountPercent
    taxPercentage = (isNaN(taxPercentage)) ? 0 : taxPercentage
    otherCharges = (isNaN(otherCharges)) ? 0 : otherCharges

    //calculate
    let total = totalCharges - (totalPayments - otherCharges)
    totalDiscount = percentage(discountPercent, totalCharges+bedCharge)
    totalTax = percentage(taxPercentage, totalCharges+bedCharge)
    // Same formula as IpdBillRepository::netPayable(): the payer's cover and the advances are deducted too.
    let cover = parseFloat($('#coverAmount').data('amount')) || 0
    let advances = parseFloat($('#advancesTotal').data('amount')) || 0
    netPayabelAmount = isNaN((totalCharges + otherCharges + totalTax) - (totalPayments + totalDiscount + cover + advances)) ? 0 : (totalCharges + otherCharges + totalTax) - (totalPayments + totalDiscount + cover + advances)
    finalNetPayabelAmount = netPayabelAmount + bedCharge
    let status = $('#billStatus')
    if (finalNetPayabelAmount > 0)
        status.text(status.data('unpaid') || 'Unpaid');
    else {
        finalNetPayabelAmount = 0
        status.text(status.data('paid') || 'Paid');
    }
    $('.netPayabelAmount').text(billMoney(finalNetPayabelAmount, $('.netPayabelAmount').data('format')));


}

// Same output as formatMoney() in PHP: decimals, separators and symbol position from the currency settings.
function billMoney (amount, f) {
    if (!f) {
        return currentCurrency + addCommas(amount.toFixed(2))
    }
    let parts = Math.abs(amount).toFixed(f.decimals).split('.')
    let number = (amount < 0 ? '-' : '') + parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, f.thousands_separator) + (parts[1] ? f.decimal_separator + parts[1] : '')
    if (!f.symbol) {
        return number
    }
    return f.symbol_position === 'after' ? number + ' ' + f.symbol : f.symbol + ' ' + number
}

function percentage (percent, total) {
    return ((percent / 100) * total)
}

document.addEventListener('DOMContentLoaded', function () {
    if (window.location.hash !== '#ipdBill') {
        return
    }
    $('[data-bs-target="#ipdBill"]').trigger('click')
    let saved = sessionStorage.getItem('ipdBillSaved')
    if (saved) {
        sessionStorage.removeItem('ipdBillSaved')
        displaySuccessMessage(saved)
        $('#ipdBillForm').prepend('<div class="alert alert-success fw-bold mb-5">' + $('<div>').text(saved).html() + '</div>')
    }
})
