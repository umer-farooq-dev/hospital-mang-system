{{-- an eye on every password field: click to see what was typed, click again to hide it --}}
<style>
    .pw-eye-wrap { position: relative; }
    .pw-eye-wrap input { padding-right: 44px; }
    .pw-eye { position: absolute; top: 50%; right: 8px; transform: translateY(-50%); border: 0; background: transparent; color: #6c757d; padding: 6px; line-height: 1; cursor: pointer; }
    .pw-eye:hover, .pw-eye:focus { color: #212529; }
</style>
<script>
    document.querySelectorAll('input[type=password]').forEach(function (input) {
        var wrap = document.createElement('div');
        wrap.className = 'pw-eye-wrap';
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);
        var eye = document.createElement('button');
        eye.type = 'button';
        eye.className = 'pw-eye';
        eye.setAttribute('aria-label', @json(__('messages.credentials.show_password')));
        eye.title = @json(__('messages.credentials.show_password'));
        eye.innerHTML = '<i class="fas fa-eye"></i>';
        eye.addEventListener('click', function () {
            var hidden = input.type === 'password';
            input.type = hidden ? 'text' : 'password';
            eye.innerHTML = hidden ? '<i class="fas fa-eye-slash"></i>' : '<i class="fas fa-eye"></i>';
            eye.title = hidden ? @json(__('messages.credentials.hide_password')) : @json(__('messages.credentials.show_password'));
            input.focus();
        });
        wrap.appendChild(eye);
    });
</script>
