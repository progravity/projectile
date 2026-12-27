<?php

namespace App\Mcp\Tools;

use App\Mcp\Input;
use App\Models\Label;
use App\Models\Status;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_account')]
#[Title('Get account')]
#[Description('Your role, and what every project shares: the statuses, the labels and the issue template. Use a status by its kind and a label by its ID.')]
#[IsReadOnly]
class GetAccountTool extends ProjectileTool
{
    protected function reply(Input $input): string|array
    {
        return [
            'account' => $this->account()->name,
            'you_are' => $this->integration()->name,
            'role' => $this->integration()->role->value,
            'model' => $this->integration()->model,
            'statuses' => $this->account()->statuses->map(fn (Status $status): array => [
                'kind' => $status->kind->value, 'name' => $status->name,
            ])->all(),
            'labels' => $this->account()->labels->map(fn (Label $label): array => [
                'id' => $label->public_id, 'name' => $label->name, 'group' => $label->group,
            ])->all(),
            'issue_template' => [
                'text' => $this->account()->issue_template,
                'required_headings' => $this->account()->issue_headings,
            ],
        ];
    }
}
