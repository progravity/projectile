<?php

namespace App\Support;

use App\Contracts\Author;
use App\Models\Integration;
use App\Models\Run;
use Closure;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Whoever is making changes now: the integration a tool call came through, or
 * else the signed-in user. Nobody, for a console command.
 */
#[Scoped]
class CurrentAuthor
{
    private ?Integration $integration = null;

    private ?Run $run = null;

    public function get(): (Author&Model)|null
    {
        return $this->integration ?? Auth::user();
    }

    public function integration(): ?Integration
    {
        return $this->integration;
    }

    /**
     * Say which of its runs the integration is working in.
     */
    public function workIn(Run $run): void
    {
        $this->run = $run;
    }

    /**
     * The model an author is now, if it is known: an integration's fixed
     * model, or that of the run it is in. Unless it named the run, that is its
     * latest one, while it is still going.
     */
    public function modelOf(?Model $author): ?string
    {
        if (! $author instanceof Integration) {
            return null;
        }

        if ($author->model !== null) {
            return $author->model;
        }

        if ($this->run?->author?->is($author)) {
            return $this->run->model;
        }

        $latest = Run::query()->whereMorphedTo('author', $author)->latest('id')->first(['id', 'model', 'ended_at']);

        return $latest?->ended_at === null ? $latest?->model : null;
    }

    /**
     * Do something as an integration.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $do
     * @return TResult
     */
    public function actAs(Integration $integration, Closure $do): mixed
    {
        $before = [$this->integration, $this->run];
        [$this->integration, $this->run] = [$integration, null];

        try {
            return $do();
        } finally {
            [$this->integration, $this->run] = $before;
        }
    }
}
