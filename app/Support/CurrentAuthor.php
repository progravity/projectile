<?php

namespace App\Support;

use App\Contracts\Author;
use App\Models\Integration;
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

    public function get(): (Author&Model)|null
    {
        return $this->integration ?? Auth::user();
    }

    public function integration(): ?Integration
    {
        return $this->integration;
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
        $before = $this->integration;
        $this->integration = $integration;

        try {
            return $do();
        } finally {
            $this->integration = $before;
        }
    }
}
