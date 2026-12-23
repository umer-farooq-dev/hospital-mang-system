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

// pay only some products of a pharmacy bill: the line's amount follows the ticked products
listenChange('.cashier-product', function () {
    let box = $(this).closest('.cashier-products');
    let line = $('.cashier-line[value="' + box.data('line') + '"]');
    let all = 0, ticked = 0;
    box.find('.cashier-product').each(function () {
        let gross = parseFloat($(this).data('gross')) || 0;
        all += gross;
        if ($(this).is(':checked')) {
            ticked += gross;
        }
    });
    line.prop('checked', ticked > 0);
    line.data('amount', all > 0 ? Math.round(parseFloat(line.data('full')) * ticked / all * 100) / 100 : 0);
    refreshCashierTotal();
});

listenChange('.cashier-line', function () {
    // the whole bill ticked or unticked: its products follow
    let box = $('.cashier-products[data-line="' + $(this).val() + '"]');
    box.find('.cashier-product').prop('checked', $(this).is(':checked'));
    $(this).data('amount', $(this).is(':checked') ? parseFloat($(this).data('full')) : 0);
    refreshCashierTotal();
});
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
