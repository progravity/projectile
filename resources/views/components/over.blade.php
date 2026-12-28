@props(['issue'])

{{-- After the title of an issue that is not to be worked any more. --}}
@if ($issue->isDone() || $issue->isCanceled()) <span class="text-sm font-normal text-muted">&middot; {{ $issue->status->name }}</span>@endif
