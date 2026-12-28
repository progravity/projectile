<?php

namespace App\Support;

use App\Models\Account;
use App\Models\FollowUp;
use App\Models\Issue;
use App\Models\Label;
use App\Models\Project;
use Illuminate\Support\Collection;

/**
 * What a project needs a person for. An issue is listed once, under the first
 * reason that fits.
 */
readonly class WaitingOnYou
{
    /**
     * @param  Collection<int, Issue>  $inReview  with the question from the latest run entry, if it has one
     * @param  Collection<int, FollowUp>  $followUps
     * @param  Collection<int, Issue>  $manual
     * @param  Collection<int, Issue>  $found
     */
    private function __construct(
        public Collection $inReview,
        public Collection $followUps,
        public Collection $manual,
        public Collection $found,
    ) {}

    public static function in(Project $project): self
    {
        $issues = $project->issues()->waitingOnYou()
            ->select(['id', 'project_id', 'number', 'title', 'status_id'])
            ->with(['project:id,prefix', 'status', 'labels', 'latestRunEntry:id,issue_id,question'])
            ->orderBy('number')->get()
            ->groupBy(fn (Issue $issue): string => match (true) {
                $issue->isInReview() => 'review',
                $issue->hasLabel(Label::MANUAL) => 'manual',
                default => 'found',
            });

        return new self(
            $issues->get('review', collect()),
            $project->followUps()->open()->with(['author', 'run', 'issue.project:id,prefix'])->orderBy('id')->get(),
            $issues->get('manual', collect()),
            $issues->get('found', collect()),
        );
    }

    /**
     * How many things are waiting in each of an account's projects, by the
     * project's key. A project with none is left out.
     *
     * @return array<int, int>
     */
    public static function counts(Account $account): array
    {
        $counts = [];

        foreach ([$account->issues()->waitingOnYou(), $account->followUps()->open()] as $waiting) {
            foreach ($waiting->toBase()->selectRaw('project_id, count(*) as waiting')->groupBy('project_id')->pluck('waiting', 'project_id') as $project => $count) {
                $counts[$project] = ($counts[$project] ?? 0) + (is_numeric($count) ? (int) $count : 0);
            }
        }

        return $counts;
    }

    /**
     * Each kind of thing that is waiting, by what the person has to do, most
     * pressing first. One with nothing in it is left out. An issue in review
     * with a question needs an answer, and one without needs its work checked.
     *
     * @return array<string, array{string, Collection<int, Issue>|Collection<int, FollowUp>}>
     */
    public function groups(): array
    {
        [$asked, $unasked] = $this->inReview->partition(fn (Issue $issue): bool => $issue->question() !== null);

        return array_filter([
            'answer' => [__('Answer'), $asked],
            'decide' => [__('Decide'), $this->followUps],
            'do' => [__('Do by hand'), $this->manual],
            'review' => [__('Review'), $unasked->concat($this->found)],
        ], fn (array $group): bool => $group[1]->isNotEmpty());
    }

    public function count(): int
    {
        return $this->inReview->count() + $this->followUps->count() + $this->manual->count() + $this->found->count();
    }
}
