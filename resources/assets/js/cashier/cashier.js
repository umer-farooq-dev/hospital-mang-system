// Cashier screen: choose the patient, total of the ticked lines, change to give, receipt print.
// Same format as formatMoney() in PHP (Settings > General): decimals, separators, symbol side.
function cashierAmount (value) {
    let el = $('#cashierTotal');
    let decimals = parseInt(el.data('decimals')) || 0;
    let parts = value.toFixed(decimals).split('.');
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, String(el.attr('data-thousands') ?? ''));
    let number = parts.join(String(el.attr('data-dec') ?? '.'));
    let symbol = el.data('symbol') || '';
    return el.data('position') === 'after' ? number + ' ' + symbol : symbol + ' ' + number;
}

function refreshCashierTotal () {
    let total = 0;
    $('.cashier-line:checked').each(function () {
        total += parseFloat($(this).data('amount')) || 0;
    });
    // a second payment method pays part of it: the cash handed over covers only the rest
    let firstDue = Math.max(0, total - (parseFloat($('[name=second_amount]').val()) || 0));
    let received = parseFloat($('#cashierReceived').val());
    $('#cashierTotal').text(cashierAmount(total));
    $('#cashierChange').text(cashierAmount(received > firstDue ? received - firstDue : 0));
}

listenChange('#cashierPatient', function () {
    window.location.href = $('#cashierPage').data('index-url') + ($(this).val() ? '?patient=' + $(this).val() : '');
});

listenChange('.cashier-line', refreshCashierTotal);
listenKeyup('#cashierReceived', refreshCashierTotal);
listenKeyup('[name=second_amount]', refreshCashierTotal);

document.addEventListener('DOMContentLoaded', function () {
    let printUrl = $('#cashierPage').data('print-url');
    if (printUrl) {
        window.open(printUrl + '?autoprint=1', '_blank');
    }
});

// Receipts log: the void/refund and payment method modals post to the receipt's own URL.
listenClick('.receipt-action', function () {
    let modal = $($(this).data('bs-target'));
    modal.find('form').attr('action', $(this).data('url'));
    modal.find('.receipt-modal-number').text($(this).data('number'));
    if ($(this).data('title')) {
        modal.find('.receipt-modal-title').text($(this).data('title'));
    }
});
