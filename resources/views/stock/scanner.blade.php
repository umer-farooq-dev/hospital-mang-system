{{--
    Barcode / QR scanner box: a scanner types the product code and Enter; the product is added to the lines below
    (or its quantity goes up by one). $mode: purchase | bill | transfer. Codes come from the medicine's "barcode" field.
--}}
@php
    $scanCodes = \App\Models\Medicine::whereNotNull('barcode')->where('barcode', '!=', '')->get(['id', 'barcode', 'category_id'])
        ->mapWithKeys(fn ($m) => [trim($m->barcode) => ['id' => $m->id, 'category' => $m->category_id]])->all();
@endphp
<div class="d-flex flex-wrap align-items-center gap-3 mb-5">
    <div class="input-group" style="max-width: 420px">
        <span class="input-group-text"><i class="fas fa-barcode"></i></span>
        <input type="text" id="stockScan" class="form-control" autocomplete="off" placeholder="{{ __('messages.stock.scan_placeholder') }}">
    </div>
    <span id="stockScanMessage" class="fs-7"></span>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const codes = @json($scanCodes);
        const mode = @json($mode);
        const box = document.getElementById('stockScan');
        const message = (text, ok) => $('#stockScanMessage').text(text).toggleClass('text-success', ok).toggleClass('text-danger', !ok);
        const bump = (input) => $(input).val((parseInt($(input).val(), 10) || 0) + 1).trigger('keyup').trigger('change');

        // the line of this product, else an empty line, else a new one
        const lineFor = (select, addButton, id) => {
            const same = $(select).filter((i, s) => String(s.value) === String(id)).first();
            if (same.length) {
                return [same, true];
            }
            let empty = $(select).filter((i, s) => !s.value).first();
            if (!empty.length && addButton) {
                $(addButton).first().trigger('click');
                empty = $(select).last();
            }
            return [empty, false];
        };

        const add = (product) => {
            if (mode === 'purchase') {
                const [select, found] = lineFor('.purchaseMedicineId', '.add-medicine-btn-purchase', product.id);
                const qty = select.closest('tr').find('.purchase-quantity');
                found ? bump(qty) : (select.val(product.id).trigger('change'), qty.val(1).trigger('keyup'));
            } else if (mode === 'bill') {
                const [select, found] = lineFor('.medicinePurchaseId', '.add-medicine-btn-medicine-bill', product.id);
                const row = select.closest('tr');
                const qty = row.find('.medicineBill-quantity');
                if (found) {
                    bump(qty);
                } else {
                    // the medicine list of a line is loaded from its category
                    row.find('.medicineBillCategoriesId').val(product.category).trigger('change');
                    $(document).one('ajaxStop', () => { select.val(product.id).trigger('change'); qty.val(1).trigger('keyup'); });
                }
            } else {
                const [select, found] = lineFor('select[name="medicine[]"]', null, product.id);
                window.fillProductOptions && select.length && window.fillProductOptions(select[0]);
                if (!select.length) {
                    return message(@json(__('messages.stock.scan_no_line')), false);
                }
                const row = select.closest('tr').removeClass('d-none');
                const qty = row.find('input[name="quantity[]"]');
                found ? bump(qty) : (select.val(product.id).trigger('change'), qty.val(1));
            }
            message(@json(__('messages.stock.scan_added')), true);
        };

        box.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter') {
                return;
            }
            e.preventDefault(); // the scanner's Enter must not submit the form
            const code = box.value.trim();
            box.value = '';
            if (code === '') {
                return;
            }
            codes[code] ? add(codes[code]) : message(@json(__('messages.stock.scan_unknown')) + ' ' + code, false);
        });
        box.focus();
    });
</script>
