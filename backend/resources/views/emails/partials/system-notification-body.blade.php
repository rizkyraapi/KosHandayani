@if (! empty($items))
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" class="email-meta-grid" style="margin:0; border-collapse:separate; border-spacing:0 10px;">
        @foreach (array_chunk($items, 2) as $row)
            <tr>
                @foreach ($row as $item)
                    <td width="50%" style="padding:14px 16px; background:#f7faf5; border:1px solid #e0eadf; border-radius:14px;">
                        <p style="margin:0 0 5px; color:#667366; font-size:12px; line-height:16px; font-weight:700;">{{ $item['label'] }}</p>
                        <p style="margin:0; color:#111c2d; font-size:15px; line-height:21px; font-weight:800;">{{ $item['value'] }}</p>
                    </td>
                @endforeach
                @if (count($row) === 1)
                    <td width="50%"></td>
                @endif
            </tr>
        @endforeach
    </table>
@endif

@if (! empty($highlight))
    @php
        $bg = $highlightTone === 'danger' ? '#fef2f2' : ($highlightTone === 'warning' ? '#fff4ed' : '#e7f8eb');
        $border = $highlightTone === 'danger' ? '#fecaca' : ($highlightTone === 'warning' ? '#fed7aa' : '#b9edc5');
        $color = $highlightTone === 'danger' ? '#b91c1c' : ($highlightTone === 'warning' ? '#9a3412' : '#006e2f');
    @endphp
    <div style="margin-top:18px; padding:16px 18px; border-radius:16px; background:{{ $bg }}; border:1px solid {{ $border }};">
        <p style="margin:0; color:{{ $color }}; font-size:14px; line-height:22px; font-weight:700;">
            {{ $highlight }}
        </p>
    </div>
@endif

@if (! empty($actionUrl))
    @include('emails.components.cta-button', [
        'url' => $actionUrl,
        'label' => $actionLabel ?? 'Lihat Detail',
    ])
@endif

@if (! empty($footnote))
    <p style="margin:26px 0 0; color:#536253; font-size:13px; line-height:21px;">
        {{ $footnote }}
    </p>
@endif
