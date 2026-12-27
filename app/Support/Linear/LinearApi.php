<?php

namespace App\Support\Linear;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Reads a Linear workspace. It only ever asks, and the key never reaches a
 * message or a log.
 */
class LinearApi
{
    private const string URL = 'https://api.linear.app/graphql';

    /**
     * What to read: for each list, its arguments and fields. Archived things
     * come too, since Linear archives finished issues by itself.
     */
    private const array LISTS = [
        'teams' => ['first: 50', 'id name key createdAt updatedAt'],
        'issueLabels' => ['first: 100, includeArchived: true', 'id name isGroup archivedAt createdAt updatedAt parent { name } team { id }'],
        'projects' => ['first: 50, includeArchived: true', 'id name description content createdAt updatedAt archivedAt trashed status { name type } teams(first: 20) { nodes { id } }'],
        'projectMilestones' => ['first: 100, includeArchived: true', 'id name description sortOrder createdAt updatedAt archivedAt project { id }'],
        'projectUpdates' => ['first: 50, includeArchived: true', 'id body health createdAt updatedAt archivedAt project { id }'],
        'issues' => ['first: 50, includeArchived: true', 'id number identifier title description createdAt updatedAt archivedAt trashed team { id } state { name type } project { id } projectMilestone { id } labels(first: 50) { nodes { id } }'],
        'issueRelations' => ['first: 100, includeArchived: true', 'id type archivedAt issue { id } relatedIssue { id }'],
        'comments' => ['first: 100, includeArchived: true', 'id body createdAt updatedAt archivedAt issue { id }'],
        'documents' => ['first: 50, includeArchived: true', 'id title content createdAt updatedAt trashed team { id } project { id } issue { id } personalUser { id }'],
        'attachments' => ['first: 100, filter: { url: { contains: "uploads.linear.app" } }', 'id issue { id }'],
    ];

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    public function read(): array
    {
        $workspace = [];

        foreach (self::LISTS as $list => [$arguments, $fields]) {
            $workspace[$list] = $this->all($list, $arguments, $fields);
        }

        return $workspace;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function all(string $list, string $arguments, string $fields): array
    {
        $query = "query (\$after: String) { {$list}({$arguments}, after: \$after) { nodes { {$fields} } pageInfo { hasNextPage endCursor } } }";
        $items = [];
        $after = null;

        do {
            $page = $this->ask($list, $query, ['after' => $after]);
            array_push($items, ...array_values($page['nodes']));
            $after = $page['pageInfo']['endCursor'] ?? null;
        } while (($page['pageInfo']['hasNextPage'] ?? false) === true && $after !== null);

        return $items;
    }

    /**
     * @param  array<string, mixed>  $variables
     * @return array{nodes: array<int, array<string, mixed>>, pageInfo?: array{hasNextPage?: bool, endCursor?: string|null}}
     */
    private function ask(string $list, string $query, array $variables): array
    {
        $key = trim((string) config('services.linear.key'));

        if ($key === '') {
            throw new LinearException(__('Set LINEAR_API_KEY in .env first.'));
        }

        try {
            $response = Http::withHeader('Authorization', $key)->acceptJson()
                ->connectTimeout(10)->timeout(60)
                ->retry([500, 2000], when: fn (Throwable $error): bool => $error instanceof ConnectionException
                    || ($error instanceof RequestException && ($error->response->serverError() || $error->response->tooManyRequests())), throw: false)
                ->post(self::URL, ['query' => $query, 'variables' => $variables]);
        } catch (ConnectionException) {
            // The original is left out on purpose: its trace could hold the key.
            throw new LinearException(__('Linear could not be reached while reading its :list.', ['list' => $list]));
        }

        $page = $response->json("data.{$list}");

        if ($response->failed() || $response->json('errors') !== null || ! is_array($page) || ! is_array($page['nodes'] ?? null)) {
            throw new LinearException(__('Linear refused to give its :list (:status). :reason', [
                'list' => $list, 'status' => $response->status(), 'reason' => str_replace($key, '…', $this->reason($response)),
            ]));
        }

        return $page;
    }

    private function reason(Response $response): string
    {
        $message = $response->json('errors.0.extensions.userPresentableMessage') ?? $response->json('errors.0.message');

        return is_string($message) ? $message : '';
    }
}
