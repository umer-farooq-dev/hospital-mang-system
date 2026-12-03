<div style="font-family: Arial, sans-serif; font-size: 14px; color: #111">
    <p>{{ __('messages.lab.mail_greeting', ['name' => $order->patient?->patientUser?->full_name]) }}</p>
    <p>{{ __('messages.lab.mail_body', ['date' => $order->ordered_at?->format('d/m/Y')]) }}</p>
    @if ($note)
        <p>{!! nl2br(e($note)) !!}</p>
    @endif
    <p>{{ getAppName() }}<br>{{ getSettingValue()['hospital_phone']['value'] ?? '' }}</p>
</div>
