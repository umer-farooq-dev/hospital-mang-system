{{-- one table per service, then the grand total (screen and print) --}}
@php($n = fn ($v) => number_format((float) $v, 0, ',', ' '))
@forelse ($sections as $section)
    <table class="ss-table">
        <thead>
            <tr class="ss-section"><th colspan="5">{{ $section['name'] }}</th></tr>
            <tr>
                <th>{{ __('messages.service_summary.nature') }}</th>
                <th class="num">{{ __('messages.service_summary.count') }}</th>
                <th class="num">{{ __('messages.service_summary.paid') }}</th>
                <th class="num">{{ __('messages.service_summary.billed') }}</th>
                <th class="num">{{ __('messages.service_summary.total') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($section['rows'] as $act => $row)
                <tr>
                    <td>{{ $act }}</td>
                    <td class="num">{{ $n($row['count']) }}</td>
                    <td class="num">{{ $n($row['paid']) }}</td>
                    <td class="num">{{ $n($row['billed']) }}</td>
                    <td class="num">{{ $n($row['paid'] + $row['billed']) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="ss-total">
                <td>{{ __('messages.service_summary.section_total', ['name' => $section['name']]) }}</td>
                <td class="num">{{ $n($section['count']) }}</td>
                <td class="num">{{ $n($section['paid']) }}</td>
                <td class="num">{{ $n($section['billed']) }}</td>
                <td class="num">{{ $n($section['paid'] + $section['billed']) }}</td>
            </tr>
        </tfoot>
    </table>
@empty
    <p class="ss-none">{{ __('messages.service_summary.none') }}</p>
@endforelse
@if ($sections->isNotEmpty())
    @php($paid = $sections->sum('paid'))
    @php($billed = $sections->sum('billed'))
    <table class="ss-table ss-grand">
        <tbody>
            <tr class="ss-total">
                <td>{{ __('messages.service_summary.grand_total') }} · {{ __('messages.service_summary.lines', ['count' => $sections->sum(fn ($s) => count($s['rows']))]) }}</td>
                <td class="num">{{ $n($sections->sum('count')) }}</td>
                <td class="num">{{ $n($paid) }}</td>
                <td class="num">{{ $n($billed) }}</td>
                <td class="num">{{ $n($paid + $billed) }}</td>
            </tr>
        </tbody>
    </table>
@endif
