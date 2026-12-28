<x-page>
    <x-list-header :$project :title="__('Documents')" :add="Gate::allows('contribute', $account) ? __('New document') : null" to="new-document" />
    <x-document-list :$documents class="mt-6" />

    @can('contribute', $account)
        <x-new-document-form class="mt-13 scroll-mt-16 border-t border-line pt-10" />
    @endcan
</x-page>
