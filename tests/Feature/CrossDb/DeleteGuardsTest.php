<?php

use App\Models\Animal;
use App\Models\Report;
use App\Models\Slot;
use App\Models\User;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

/**
 * Delete-side guards for the logical (cross-database) foreign keys.
 *
 * No database can stop these deletes, because the referencing rows live on a
 * different server, so each delete path has to check for them itself and has to
 * refuse, not proceed, when it cannot look. A guard that passes because the other
 * database was down is the same as no guard.
 *
 * An outage is simulated by pointing one connection at a closed local port, the
 * same technique as DegradedConnectivityTest. The helper has its own name because
 * that file already defines a global forceConnectionOffline().
 */

function simulateOutage(string $connection): void
{
    Config::set("database.connections.{$connection}.host", '127.0.0.1');
    Config::set("database.connections.{$connection}.port", 1);

    // The connection is usually already open (DatabaseTransactions begins a transaction on all five
    // before the test body runs), and changing the config does not touch an open connection. Without
    // this, a query made straight on DB::connection($connection) never sees the outage.
    DB::purge($connection);
}

function visitListEntryExists(int $animalId): bool
{
    return DB::connection('booking')->table('visit_list_animal')->where('animalID', $animalId)->exists();
}

it('refuses to delete an account that still has a booking', function () {
    $user = $this->makeAdopter();
    $this->makeBookingFor($user);

    $response = $this->actingAs($user)->delete('/profile', ['password' => 'password']);

    $response->assertSessionHasErrorsIn('userDeletion', 'error');
    expect(User::find($user->id))->not->toBeNull();
    $this->assertAuthenticated();
});

it('refuses to delete an account that still has a report', function () {
    $user = $this->makePublicUser();
    Report::factory()->create(['userID' => $user->id]);

    $response = $this->actingAs($user)->delete('/profile', ['password' => 'password']);

    $response->assertSessionHasErrorsIn('userDeletion', 'error');
    expect(User::find($user->id))->not->toBeNull();
});

it('refuses to delete an account when a referencing database cannot be checked', function () {
    $user = $this->makeAdopter();
    simulateOutage('booking');

    $response = $this->actingAs($user)->delete('/profile', ['password' => 'password']);

    $response->assertSessionHasErrorsIn('userDeletion', 'error');
    expect(User::find($user->id))->not->toBeNull();
});

it('removes an animal from visit lists when the animal is deleted', function () {
    $admin = $this->makeAdmin();
    $animal = $this->makeAnimalWithProfile();
    $this->makeVisitListFor($this->makeAdopter(), [$animal]);
    expect(visitListEntryExists($animal->id))->toBeTrue();

    $this->actingAs($admin)->delete("/animal/{$animal->id}");

    expect(Animal::find($animal->id))->toBeNull();
    expect(visitListEntryExists($animal->id))->toBeFalse();
});

it('refuses to delete an animal when the reporting database cannot be checked', function () {
    $admin = $this->makeAdmin();
    $animal = $this->makeAnimalWithProfile();
    simulateOutage('reporting');

    $response = $this->actingAs($admin)->delete("/animal/{$animal->id}");

    $response->assertSessionHasErrors('error');
    expect(Animal::find($animal->id))->not->toBeNull();
});

it('refuses to delete a slot when the animals database cannot be checked', function () {
    $admin = $this->makeAdmin();
    $slot = Slot::factory()->create();
    simulateOutage('animals');

    $response = $this->actingAs($admin)->delete("/shelter-management/slots/{$slot->id}");

    $response->assertSessionHas('error');
    expect(Slot::find($slot->id))->not->toBeNull();
});
