{{-- Exams from the catalogue with search: the chosen name is added as a new line of the Exam field (free text stays possible). --}}
<div class="mb-3">
<select id="prescriptionExamPicker" class="form-select" data-control="select2" data-placeholder="{{ __('messages.prescription.exam_search') }}">
    <option value=""></option>
    @php
        // laboratory and imaging first: what a doctor writes most
        $examGroups = \App\Models\ExamOrder::catalogue();
        $first = array_intersect_key($examGroups, array_flip([__('messages.exam_orders.laboratory'), __('messages.exam_orders.imaging')]));
        $examGroups = $first + $examGroups;
    @endphp
    @foreach ($examGroups as $group => $tests)
        <optgroup label="{{ $group }}">
            @foreach ($tests as $name)
                <option value="{{ $name }}">{{ $name }}</option>
            @endforeach
        </optgroup>
    @endforeach
</select>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        $(document).on('change', '#prescriptionExamPicker', function () {
            let name = $(this).val();
            if (!name) {
                return;
            }
            let field = $('textarea[name=test]');
            let text = field.val().replace(/\s+$/, '');
            field.val((text ? text + '\n' : '') + name);
            $(this).val('').trigger('change.select2');
        });
    });
</script>
