<x-page>
    <x-trail :links="[$project->name => route('projects.show', $project->prefix)]" />
    <h1 class="text-title">{{ __('Documents') }}</h1>
    <x-document-list :$documents :$account class="mt-6" />
</x-page>
