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
        - A follow-up is something left for a person to decide or do.
        - Pick up here is a project's list of the steps to take next. A run cannot end until it is written.
        - Your role is in get_account. A Planner can do everything. A Builder reads everything, creates issues, comments, adds agent notes and follow-ups, and writes its runs and Pick up here. It asks the planner for the rest.

        To run an epic: read it, start_run, then for each issue get_next_issue, start_entry, do the work, end_entry. Then write_pick_up_here and end_run.

        A tool that takes a project or an issue also takes its ID, which get_project and get_issue show. Domains, labels, milestones, documents and runs go by ID only. Empty fields are left out of replies. Texts are Markdown; change part of one with edit_text.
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
        Tools\GetWaitingOnYouTool::class,
        Tools\ListFollowUpsTool::class,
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
        Tools\WritePickUpHereTool::class,
        Tools\AddFollowUpTool::class,
        Tools\CloseFollowUpTool::class,
    ];
}
