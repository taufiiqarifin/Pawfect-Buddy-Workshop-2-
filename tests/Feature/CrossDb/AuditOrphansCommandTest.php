<?php

use App\Models\Adoption;
use App\Services\Backup\LogicalForeignKeyAudit;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * db:audit-orphans is the nightly reconciliation: it counts rows whose logical (cross-database)
 * foreign key points at something that no longer exists.
 *
 * The database is shared with the rest of the suite, and stored-procedure tests commit rows outside
 * the test transaction, so "zero orphans" cannot be assumed. The tests that use the real databases
 * therefore compare the count before and after planting one orphan. The exit codes are checked with
 * a mocked audit, which needs no data at all.
 */

const ADOPTION_ANIMAL = 'booking.adoption.animalID -> animals.animal.id';

it('counts one more orphan after an animal is removed from under an adoption', function () {
    $audit = app(LogicalForeignKeyAudit::class);
    $before = $audit->run();

    $animal = $this->makeAnimalWithProfile();
    Adoption::factory()->create(['animalID' => $animal->id]);

    // The gap docs/04-foreign-keys.md describes: the animal goes away without the guarded delete,
    // so the adoption in the booking database keeps a reference to it.
    DB::connection('animals')->table('animal_profile')->where('animalID', $animal->id)->delete();
    DB::connection('animals')->table('animal')->where('id', $animal->id)->delete();

    $after = $audit->run();

    expect($after[ADOPTION_ANIMAL])->toBe($before[ADOPTION_ANIMAL] + 1);
    foreach (array_diff_key($after, [ADOPTION_ANIMAL => 1]) as $label => $count) {
        expect($count)->toBe($before[$label], "unrelated check changed: {$label}");
    }
});

it('names the broken reference and fails the command when there is an orphan', function () {
    $animal = $this->makeAnimalWithProfile();
    Adoption::factory()->create(['animalID' => $animal->id]);
    DB::connection('animals')->table('animal_profile')->where('animalID', $animal->id)->delete();
    DB::connection('animals')->table('animal')->where('id', $animal->id)->delete();

    $this->artisan('db:audit-orphans')
        ->expectsOutputToContain(ADOPTION_ANIMAL)
        ->expectsOutputToContain('Logical foreign key orphans were found.')
        ->assertExitCode(1);
});

it('exits 0 when the audit finds nothing', function () {
    $this->mock(LogicalForeignKeyAudit::class, function ($mock) {
        $mock->shouldReceive('run')->andReturn(['a.b.c -> d.e.f' => 0, 'g.h.i -> j.k.l' => 0]);
        $mock->shouldReceive('hasOrphans')->andReturn(false);
    });

    $this->artisan('db:audit-orphans')
        ->expectsOutputToContain('0 orphan(s) in 2 check(s), 0 skipped')
        ->assertExitCode(0);
});

it('exits 2 when a check could not run because a database was unreachable', function () {
    $this->mock(LogicalForeignKeyAudit::class, function ($mock) {
        $mock->shouldReceive('run')->andReturn(['a.b.c -> d.e.f' => 0, 'g.h.i -> j.k.l' => null]);
        $mock->shouldReceive('hasOrphans')->andReturn(false);
    });

    $this->artisan('db:audit-orphans')
        ->expectsOutputToContain('skipped (database unreachable)')
        ->assertExitCode(2);
});

it('prints a machine-readable result with --json', function () {
    Artisan::call('db:audit-orphans', ['--json' => true]);

    $result = json_decode(Artisan::output(), true);

    expect($result)->toHaveKeys(['checks', 'orphans', 'skipped'])
        ->and($result['checks'])->toHaveCount(12)
        ->and($result['orphans'])->toBe(array_sum(array_filter($result['checks'], 'is_int')));
});
