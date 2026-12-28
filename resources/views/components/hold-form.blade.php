@props(['copy', 'context'])

{{-- Hold's email signup. It is shown before the session starts, so it uses no
     session, @csrf or old(). Its answer comes back as "?hold=". --}}
@php
    $action = url(trim((string) config('jamesgifford.hold.routes.prefix', 'hold'), '/').'/signup');
    $honeypot = config('jamesgifford.hold.spam.honeypot_field', 'website');
    $status = request('hold');
@endphp

@if ($status === 'subscribed')
    <p role="status" class="mt-6 rounded-lg border border-line bg-code px-4 py-3 font-medium">{{ $copy['success'] }}</p>
@elseif ($status === 'invalid')
    <p role="alert" class="mt-6 rounded-lg border border-line bg-code px-4 py-3 font-medium text-warn">{{ $copy['invalid'] }}</p>
@endif

<form method="POST" action="{{ $action }}" class="mt-6 space-y-4 text-start">
    <input type="hidden" name="context" value="{{ $context }}">

    {{-- Real people never see or fill this. --}}
    <div class="absolute -left-[9999px] size-px overflow-hidden" aria-hidden="true">
        <label for="{{ $honeypot }}">{{ $copy['honeypot_label'] }}</label>
        <input type="text" id="{{ $honeypot }}" name="{{ $honeypot }}" tabindex="-1" autocomplete="off">
    </div>

    {{-- Plain controls: Flux's look for errors that nothing has shared yet. --}}
    <div>
        <label for="hold-email" class="text-sm font-medium">{{ $copy['email_label'] }}</label>
        <input type="email" id="hold-email" name="email" placeholder="{{ $copy['email_placeholder'] }}" required autofocus class="mt-2 min-h-11 w-full rounded-lg border border-field bg-card px-3 text-sm">
    </div>
    <button type="submit" class="min-h-11 w-full rounded-lg bg-accent px-4 text-sm font-semibold text-btnfg">{{ $copy['button'] }}</button>
</form>
<p class="mt-4 text-sm text-muted">{{ $copy['note'] }}</p>
