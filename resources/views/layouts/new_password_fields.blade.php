{{-- Edit forms: the admin can give a new password; left empty, the current one is kept --}}
<div class="row mt-3">
    <div class="col-md-6 mb-5">
        {{ Form::label('password', __('messages.change_password.new_password') . ':', ['class' => 'form-label']) }}
        {{ Form::password('password', ['class' => 'form-control', 'minlength' => 8, 'autocomplete' => 'new-password', 'placeholder' => __('messages.user.password_keep_hint')]) }}
    </div>
    <div class="col-md-6 mb-5">
        {{ Form::label('password_confirmation', __('messages.user.password_confirmation') . ':', ['class' => 'form-label']) }}
        {{ Form::password('password_confirmation', ['class' => 'form-control', 'minlength' => 8, 'autocomplete' => 'new-password']) }}
    </div>
</div>
