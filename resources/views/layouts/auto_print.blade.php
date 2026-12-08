{{-- Opens the print dialog of a receipt or report at once, in a hidden frame (pop-up blockers do not stop it). The page printed must call print() when autoprint=1. --}}
<iframe src="{{ $url }}" title="print" aria-hidden="true" tabindex="-1"
        style="position:fixed; right:0; bottom:0; width:0; height:0; border:0; visibility:hidden"></iframe>
