<div class="flex flex-col gap-px">
    {{-- Open --}}
    <div class="flex flex-col gap-px left-min:hidden">
        <div class="flex min-h-11 items-center justify-between ps-2.5 text-sm font-semibold text-muted">
            {{ __('Projects') }}
            @if ($account)
                @can('contribute', $account)
                    <a href="{{ route('home') }}#new-project" wire:navigate data-tip aria-label="{{ __('New project') }}" class="flex size-11 items-center justify-center rounded-lg text-ink2 hover:bg-track">
                        <x-icon name="plus" :size="18" />
                    </a>
                @endcan
            @endif
        </div>

        <ul class="flex flex-col gap-px">
            @foreach ($projects as $project)
                @php($isOpen = $project->is($current))
                <li wire:key="project-{{ $project->prefix }}">
                    <div @class(['flex rounded-lg text-sm text-ink hover:bg-track', 'in-data-folded:bg-card' => $isOpen])>
                        @if ($isOpen)
                            {{-- app.js keeps its state and name, which a refresh must not undo. --}}
                            <button type="button" wire:ignore.self data-fold="{{ $project->prefix }}" data-label-open="{{ __('Open :project', ['project' => $project->name]) }}" data-label-minimize="{{ __('Minimize :project', ['project' => $project->name]) }}" aria-label="{{ __('Minimize :project', ['project' => $project->name]) }}" aria-expanded="true" aria-controls="project-pages" class="flex min-h-10 w-9 shrink-0 items-center justify-center rounded-lg text-muted hover:text-ink">
                                <x-icon name="chevron-down" :size="16" class="in-data-folded:-rotate-90" />
                            </button>
                        @endif
                        <a href="{{ route('projects.show', $project->prefix) }}" wire:navigate @if (! $isOpen) data-open-project="{{ $project->prefix }}" @endif @class(['flex min-h-10 min-w-0 flex-1 items-center gap-2.5 rounded-lg pe-2.5', 'ps-2.5' => ! $isOpen])>
                            @if (! $isOpen)
                                <x-icon name="chevron-right" :size="16" class="text-muted" />
                            @endif
                            <span @class(['min-w-0 truncate', 'font-bold' => $isOpen, 'font-medium' => ! $isOpen])>{{ $project->name }}</span>
                            <span class="ms-auto text-xs text-muted tabular-nums">{{ $project->prefix }}</span>
                        </a>
                    </div>

                    @if ($isOpen)
                        <ul id="project-pages" class="in-data-folded:hidden ms-[17px] mt-0.5 mb-1.5 flex flex-col gap-px border-s border-field ps-2">
                            @foreach ($pages as $page => [$label, $address])
                                <li wire:key="page-{{ $page }}">
                                    <x-sidebar-row :icon="$page" :$label :href="$address" :current="$section === $page && $epicId === ''" wire:navigate>
                                        @if ($page === 'follow-ups' && $openFollowUps > 0)
                                            <span class="ms-auto text-xs font-bold text-accent tabular-nums">{{ $openFollowUps }}<span class="sr-only"> {{ __('open') }}</span></span>
                                        @endif
                                    </x-sidebar-row>

                                    @if ($page === 'epics' && ($epics->isNotEmpty() || $moreEpics > 0))
                                        <ul class="ms-[17px] mt-0.5 mb-1.5 flex flex-col gap-px border-s border-field ps-2">
                                            @foreach ($epics as $epic)
                                                <li wire:key="epic-{{ $epic->public_id }}">
                                                    <x-sidebar-row :label="$epic->name" :href="route('epics.show', $epic)" :current="$epicId === $epic->public_id" wire:navigate />
                                                </li>
                                            @endforeach
                                            @if ($moreEpics > 0)
                                                <li><x-sidebar-row :label="__(':count more', ['count' => $moreEpics])" :href="$address" class="text-muted!" wire:navigate /></li>
                                            @endif
                                        </ul>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>

    {{-- Minimized --}}
    <div class="hidden flex-col gap-px left-min:flex">
        <button type="button" popovertarget="project-list" data-tip aria-label="{{ $current ? __(':project. Switch project', ['project' => $current->name]) : __('Projects') }}" class="flex h-14 w-11 flex-col items-center justify-center rounded-lg border-[1.5px] border-accent bg-card text-xs leading-tight font-bold text-ink">
            @if ($current)
                {{-- Five wide letters do not fit at the full size. --}}
                <span @class(['tracking-tighter' => Str::length($current->prefix) > 3])>{{ $current->prefix }}</span>
            @else
                <x-icon name="projects" />
            @endif
            <x-icon name="chevrons" :size="18" />
        </button>

        @if ($current)
            <div class="mx-1.5 my-2 border-t border-field"></div>
            <ul class="flex flex-col gap-px">
                @foreach ($pages as $page => [$label, $address])
                    <li wire:key="icon-{{ $page }}">
                        <a href="{{ $address }}" wire:navigate data-tip aria-label="{{ $label }}" @if ($section === $page) aria-current="page" @endif @class(['relative flex size-11 items-center justify-center rounded-lg', 'bg-card text-ink' => $section === $page, 'text-ink2 hover:bg-track' => $section !== $page])>
                            <x-icon :name="$page" :size="21" />
                            @if ($page === 'follow-ups' && $openFollowUps > 0)
                                <span class="absolute -top-0.5 -right-0.5 min-w-5 rounded-full bg-accent px-1 text-center text-xs leading-5 font-bold text-btnfg tabular-nums">{{ $openFollowUps }}</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <x-menu-panel id="project-list" :label="__('Switch project')" from="beside" class="w-[280px]">
        <div x-data="{ find: '' }" class="flex flex-col gap-px">
            <label class="mb-1.5 flex min-h-11 items-center gap-2.5 rounded-lg border border-field px-2.5 text-muted focus-within:outline-3 focus-within:outline-accent">
                <x-icon name="search" :size="18" />
                <input type="text" x-model="find" autofocus autocomplete="off" aria-label="{{ __('Find a project') }}" placeholder="{{ __('Find a project') }}" class="min-w-0 flex-1 bg-transparent text-ink outline-none" />
            </label>
            @foreach ($projects as $project)
                <a wire:key="switch-{{ $project->prefix }}" href="{{ route('projects.show', $project->prefix) }}" wire:navigate data-name="{{ Str::lower("{$project->name} {$project->prefix}") }}" x-show="$el.dataset.name.includes(find.trim().toLowerCase())" @if ($project->is($current)) aria-current="true" @else data-open-project="{{ $project->prefix }}" @endif class="flex min-h-10 shrink-0 items-center gap-2.5 rounded-lg px-2.5 font-medium text-ink hover:bg-track">
                    <span class="w-14 shrink-0 text-xs font-semibold text-muted tabular-nums">{{ $project->prefix }}</span>
                    <span class="min-w-0 truncate">{{ $project->name }}</span>
                    @if ($project->is($current))
                        <x-icon name="check" :size="18" class="ms-auto text-accent" />
                    @endif
                </a>
            @endforeach
            <div class="my-1.5 border-t border-line"></div>
            <a href="{{ route('home') }}" wire:navigate class="flex min-h-10 items-center gap-2.5 rounded-lg px-2.5 font-medium text-ink2 hover:bg-track">
                <x-icon name="projects" :size="18" />{{ __('All projects') }}
            </a>
            @if ($account)
                @can('contribute', $account)
                    <a href="{{ route('home') }}#new-project" wire:navigate class="flex min-h-10 items-center gap-2.5 rounded-lg px-2.5 font-medium text-ink2 hover:bg-track">
                        <x-icon name="plus" :size="18" />{{ __('New project') }}
                    </a>
                @endcan
            @endif
        </div>
    </x-menu-panel>
</div>
