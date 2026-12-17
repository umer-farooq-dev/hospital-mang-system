{{-- Asks the reason of a change to an issued bill. ajax=true: posted by bill-revision JS (JSON answer, page reload) --}}
<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ $action }}" class="{{ $ajax ? 'bill-revision-form' : '' }}">
                @csrf
                <div class="modal-header">
                    <h3 class="modal-title">{{ $title }}</h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted mb-4">{{ $hint }}</p>
                    <label class="form-label required" for="{{ $id }}Reason">{{ __('messages.bill_revision.reason') }}</label>
                    <textarea name="{{ $field }}" id="{{ $id }}Reason" class="form-control" rows="3" required minlength="3" maxlength="1000"></textarea>
                </div>
                <div class="modal-footer gap-2">
                    <button type="button" class="btn btn-secondary m-0" data-bs-dismiss="modal">{{ __('messages.bill_revision.close') }}</button>
                    <button type="submit" class="btn btn-danger m-0">{{ $button }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
