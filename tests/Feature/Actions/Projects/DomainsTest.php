<?php

use App\Actions\Projects\AddDomain;
use App\Actions\Projects\RemoveDomain;
use App\Actions\Projects\RenameDomain;
use App\Models\Domain;
use App\Models\Issue;
use App\Models\Project;
use Illuminate\Validation\ValidationException;

it('adds a domain to a project', function () {
    $project = Project::factory()->create();

    app(AddDomain::class)->handle($project, ['name' => 'Billing']);

    expect($project->domains()->sole())->name->toBe('Billing')->account_id->toBe($project->account_id);
});

it('rejects a second domain of the same name in the project', function () {
    $domain = Domain::factory()->create(['name' => 'Billing']);

    expect(fn () => app(AddDomain::class)->handle($domain->project, ['name' => 'Billing']))
        ->toThrow(ValidationException::class, 'The name has already been taken.');
});

it('allows a domain name that another project uses', function () {
    Domain::factory()->create(['name' => 'Billing']);
    $project = Project::factory()->create();

    app(AddDomain::class)->handle($project, ['name' => 'Billing']);

    expect($project->domains()->count())->toBe(1);
});

it('renames a domain', function () {
    $domain = Domain::factory()->create(['name' => 'Biling']);

    app(RenameDomain::class)->handle($domain, ['name' => 'Billing']);

    expect($domain->fresh()->name)->toBe('Billing');
});

it('removes a domain and keeps its issues', function () {
    $domain = Domain::factory()->create();
    $issue = Issue::factory()->for($domain->project)->create(['domain_id' => $domain->id]);

    app(RemoveDomain::class)->handle($domain);

    $this->assertModelMissing($domain);
    expect($issue->fresh()->domain_id)->toBeNull();
});
