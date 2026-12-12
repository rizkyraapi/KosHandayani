@php
    $title = $title ?? 'Notifikasi KosHandayani';
    $preheader = $preheader ?? 'Informasi terbaru dari KosHandayani.';
    $eyebrow = $eyebrow ?? 'KosHandayani';
    $recipientName = $recipientName ?? 'Pengguna';
    $introMessage = $introMessage ?? 'Berikut adalah pembaruan terbaru terkait akun atau hunian Anda.';
    $slot = view('emails.partials.system-notification-body', [
        'items' => $items ?? [],
        'highlight' => $highlight ?? null,
        'highlightTone' => $highlightTone ?? 'info',
        'actionUrl' => $actionUrl ?? null,
        'actionLabel' => $actionLabel ?? 'Buka KosHandayani',
        'footnote' => $footnote ?? null,
    ])->render();
@endphp

@extends('emails.layout')

@section('content')
    @include('emails.components.content', [
        'title' => $title,
        'intro' => 'Halo <strong style="color:#111c2d;">'.e($recipientName).'</strong>, '.$introMessage,
        'slot' => $slot,
    ])
@endsection
