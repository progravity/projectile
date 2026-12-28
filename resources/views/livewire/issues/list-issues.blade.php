<x-page>
    <x-list-header :$project :title="__('Issues')" :add="Gate::allows('contribute', $account) ? __('New issue') : null" to="new-issue" />

    <div role="group" aria-label="{{ __('Filters') }}" class="mt-6 grid grid-cols-2 gap-3 sm:flex sm:*:min-w-0 sm:*:flex-1">
        <flux:select wire:model.live="status" :aria-label="__('Status')">
            <flux:select.option value="">{{ __('Any status') }}</flux:select.option>
            @foreach ($statuses as $item)
                <flux:select.option :value="$item->kind->value">{{ $item->name }}</flux:select.option>
            @endforeach
        </flux:select>
        <flux:select wire:model.live="label" :aria-label="__('Label')">
            <flux:select.option value="">{{ __('Any label') }}</flux:select.option>
            @foreach ($labels as $item)
                <flux:select.option :value="$item->public_id">{{ $item->name }}</flux:select.option>
            @endforeach
        </flux:select>
        <flux:select wire:model.live="domain" :aria-label="__('Domain')">
            <flux:select.option value="">{{ __('Any domain') }}</flux:select.option>
            @foreach ($domains as $item)
                <flux:select.option :value="$item->public_id">{{ $item->name }}</flux:select.option>
            @endforeach
        </flux:select>
        <flux:select wire:model.live="ready" :aria-label="__('Ready for Claude Code')">
            <flux:select.option value="">{{ __('Ready or not') }}</flux:select.option>
            <flux:select.option value="yes">{{ __('Ready') }}</flux:select.option>
            <flux:select.option value="no">{{ __('Not ready') }}</flux:select.option>
        </flux:select>
    </div>

    @if ($groups === [])
        <p class="mt-8 text-muted">{{ __('No issues to show.') }}</p>
    @endif

    @foreach ($groups as ['status' => $group, 'count' => $count, 'folds' => $folds, 'issues' => $issues])
        @php($kind = $group->kind->value)
        <section wire:key="group-{{ $kind }}" aria-labelledby="group-{{ $kind }}" class="mt-10">
            <h2 id="group-{{ $kind }}" class="text-section">
                @if ($folds)
                    <button type="button" wire:click="toggle('{{ $kind }}')" aria-expanded="{{ $issues === null ? 'false' : 'true' }}" class="-my-1.5 inline-flex min-h-11 items-center gap-2 hover:underline">
                        <span>{{ $group->name }} <span class="font-medium text-muted tabular-nums">{{ $count }}</span></span>
                        <x-icon :name="$issues === null ? 'chevron-right' : 'chevron-down'" class="text-accent" />
                    </button>
                @else
                    {{ $group->name }} <span class="font-medium text-muted tabular-nums">{{ $count }}</span>
                @endif
            </h2>

            @if ($issues !== null)
                <ul class="mt-4">
                    @foreach ($issues as $issue)
                        <x-row wire:key="issue-{{ $issue->identifier() }}" :$issue>
                            {{ $issue->title }}
                            <x-slot:supporting>{{ collect([
                                match (true) {
                                    $group->kind === App\Enums\StatusKind::Todo && ! $issue->is_ready => __('Not ready yet'),
                                    $group->kind === App\Enums\StatusKind::Backlog && $issue->is_ready => __('Ready'),
                                    default => null,
                                },
                                $issue->domain?->name,
                                ...$issue->labels->pluck('name'),
                            ])->filter()->join(' · ') }}</x-slot:supporting>
                        </x-row>
                    @endforeach
                </ul>
                @if ($count > $issues->count())
                    <button type="button" wire:click="showAll('{{ $kind }}')" class="link min-h-11 text-sm" aria-label="{{ __('Show all :count in :group', ['count' => $count, 'group' => $group->name]) }}">{{ __('Show all :count', ['count' => $count]) }}</button>
                @endif
            @endif
        </section>
    @endforeach

    @can('contribute', $account)
        <form wire:submit="createIssue" id="new-issue" class="mt-13 scroll-mt-16 space-y-5 border-t border-line pt-10">
            <h2 class="text-section">{{ __('Add an issue') }}</h2>
            <flux:input wire:model="issueForm.title" :label="__('Title')" required />
            <flux:textarea wire:model="issueForm.description" :label="__('Description (optional)')" :description="__('In Markdown. It starts as the account’s issue template.')" rows="14" />
            <flux:button type="submit" variant="primary">{{ __('Add issue') }}</flux:button>
        </form>
    @endcan
</x-page>
