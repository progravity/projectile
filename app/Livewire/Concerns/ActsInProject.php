<?php

namespace App\Livewire\Concerns;

use App\Models\Project;
use Livewire\Attributes\Locked;

/**
 * For a page about one project, found in the page's account by its prefix or
 * its public ID.
 */
trait ActsInProject
{
    use ActsInAccount;

    #[Locked]
    public string $prefix = '';

    public function mountActsInProject(string $prefix): void
    {
        $this->prefix = $prefix;
        $this->prefix = $this->project()->prefix;
    }

    protected function project(): Project
    {
        return $this->account()->projects()->identifiedBy($this->prefix)->firstOrFail();
    }
}
