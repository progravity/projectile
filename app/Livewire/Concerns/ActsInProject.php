<?php

namespace App\Livewire\Concerns;

use App\Models\Project;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;

/**
 * For a page about one project, found by its prefix in the page's account.
 */
trait ActsInProject
{
    use ActsInAccount;

    #[Locked]
    public string $prefix = '';

    public function mountActsInProject(string $prefix): void
    {
        $this->prefix = Str::upper($prefix);
        $this->project();
    }

    protected function project(): Project
    {
        return $this->account()->projects()->where('prefix', $this->prefix)->firstOrFail();
    }
}
