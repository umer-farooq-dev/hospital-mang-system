{{-- an eye on every password field: click to see what was typed, click again to hide it --}}
<style>
    .pw-eye-wrap { position: relative; }
    .pw-eye-wrap input { padding-right: 44px; }
    .pw-eye { position: absolute; top: 50%; right: 8px; transform: translateY(-50%); border: 0; background: transparent; color: #6c757d; padding: 6px; line-height: 1; cursor: pointer; }
    .pw-eye:hover, .pw-eye:focus { color: #212529; }
    .pw-eye-wrap:has(.is-invalid) ~ .invalid-feedback { display: block; }
</style>
<script>
    (function () {
        var show = @json(__('messages.credentials.show_password')), hide = @json(__('messages.credentials.hide_password'));
        var setEye = function (input, eye, visible) {
            input.type = visible ? 'text' : 'password';
            eye.innerHTML = visible ? '<i class="fas fa-eye-slash"></i>' : '<i class="fas fa-eye"></i>';
            eye.title = visible ? hide : show;
            eye.setAttribute('aria-label', eye.title);
        };
        document.querySelectorAll('input[type=password]').forEach(function (input) {
            if (input.dataset.pwEye) { return; }
            input.dataset.pwEye = '1';
            var wrap = document.createElement('div');
            wrap.className = 'pw-eye-wrap';
            input.parentNode.insertBefore(wrap, input);
            wrap.appendChild(input);
            var eye = document.createElement('button');
            eye.type = 'button';
            eye.className = 'pw-eye';
            eye.tabIndex = -1;
            setEye(input, eye, false);
            eye.addEventListener('click', function () {
                setEye(input, eye, input.type === 'password');
                input.focus();
            });
            wrap.appendChild(eye);
        });
        // a closed window hides its passwords again
        if (!window.pwEyeModalReset) {
            window.pwEyeModalReset = true;
            document.addEventListener('hidden.bs.modal', function (e) {
                e.target.querySelectorAll('input[data-pw-eye]').forEach(function (input) {
                    var eye = input.parentNode.querySelector('.pw-eye');
                    if (eye) { setEye(input, eye, false); }
                });
            });
        }
    })();
</script>
