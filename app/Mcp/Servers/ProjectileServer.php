<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

/**
 * Everything an integration can reach, as the tools it calls.
 */
#[Name('Projectile')]
#[Version('1.0.0')]
class ProjectileServer extends Server
{
    /**
     * Enough for every tool on the first page, as not every client asks for a second.
     */
    public int $defaultPaginationLength = 50;

    protected string $instructions = <<<'MARKDOWN'
        Projectile holds the plans and work of an account.

        - A project is an app or product. Its prefix (CB) names it.
        - An issue is one unit of work, named CB-24. It may need other issues finished first.
        - An epic is several issues with one outcome, named CB/online-booking.
        - The run order is an epic's list of issues, in the order to work them. The next issue is the first that is in Todo, ready, and has its needs finished.
        - A run is one session of AI work on an epic or a single issue, with an entry for each issue worked.

        To run an epic: read it, start_run, then for each issue get_next_issue, start_entry, do the work, end_entry. Then end_run.

        Domains, labels, milestones, documents and runs go by ID. Empty fields are left out of replies. Texts are Markdown; change part of one with edit_text.
        MARKDOWN;

    /**
     * @var array<int, class-string<Server\Tool>>
     */
    protected array $tools = [
        Tools\GetAccountTool::class,
        Tools\ListProjectsTool::class,
        Tools\GetProjectTool::class,
        Tools\ListIssuesTool::class,
        Tools\GetIssueTool::class,
        Tools\GetEpicTool::class,
        Tools\GetNextIssueTool::class,
        Tools\ListDocumentsTool::class,
        Tools\GetDocumentTool::class,
        Tools\GetRunTool::class,
        Tools\CreateProjectTool::class,
        Tools\UpdateProjectTool::class,
        Tools\CreateIssueTool::class,
        Tools\UpdateIssueTool::class,
        Tools\AddAgentNoteTool::class,
        Tools\AddCommentTool::class,
        Tools\CreateEpicTool::class,
        Tools\UpdateEpicTool::class,
        Tools\ArrangeEpicTool::class,
        Tools\CreateDocumentTool::class,
        Tools\UpdateDocumentTool::class,
        Tools\EditTextTool::class,
        Tools\StartRunTool::class,
        Tools\StartEntryTool::class,
        Tools\EndEntryTool::class,
        Tools\UpdateRunTool::class,
        Tools\EndRunTool::class,
    ];
}
