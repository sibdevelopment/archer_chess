@php
    $fullText = (string) $text;
    $preview = \Illuminate\Support\Str::limit($fullText, $limit, '');
@endphp
@if ($preview !== $fullText)
    <span>{{ $preview }}</span><button type="button" class="btn btn-link p-0 ms-1 align-baseline"
        data-bs-toggle="modal" data-bs-target="#{{ $modalId }}" data-full-table-text="{{ $fullText }}"
        aria-haspopup="dialog" aria-label="{{ $buttonLabel }}" title="{{ $buttonLabel }}">...</button>
@else
    {{ $fullText }}
@endif
