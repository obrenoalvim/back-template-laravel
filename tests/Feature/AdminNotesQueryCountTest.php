<?php

declare(strict_types=1);

use App\Models\Note;
use App\Models\User;
use Illuminate\Support\Facades\DB;

function countQueriesFor(Closure $callback): int
{
    $count = 0;
    $listener = function () use (&$count) {
        $count++;
    };

    DB::listen($listener);
    $callback();

    return $count;
}

it('lists notes with owners in a fixed number of queries, not one per note', function () {
    $owner = User::factory()->create();
    Note::factory()->count(1)->create(['user_id' => $owner->id]);

    $oneNoteQueries = countQueriesFor(function () {
        Note::query()->with('user:id,email')->get();
    });

    Note::factory()->count(9)->create(['user_id' => $owner->id]);

    $tenNoteQueries = countQueriesFor(function () {
        Note::query()->with('user:id,email')->get();
    });

    // with('user') eager loads owners as: 1 query for notes + 1 "WHERE IN"
    // query for their owners, no matter how many notes exist. If someone
    // removes with() and this degrades to one query per note, the second
    // measurement (10 notes) grows while the first (1 note) doesn't.
    expect($oneNoteQueries)->toBe(2);
    expect($tenNoteQueries)->toBe($oneNoteQueries);
});

it('admin can list notes with the owner email included', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $token = $admin->createToken('api')->plainTextToken;

    $owner = User::factory()->create();
    Note::factory()->count(2)->create(['user_id' => $owner->id]);

    $response = $this->withHeader('Authorization', "Bearer $token")
        ->getJson('/api/admin/notes')
        ->assertOk();

    $notes = $response->json('notes');
    expect($notes)->toHaveCount(2);
    foreach ($notes as $note) {
        expect($note['owner_email'])->toBe($owner->email);
    }
});

it('forbids a regular user from listing notes', function () {
    $user = User::factory()->create();
    $token = $user->createToken('api')->plainTextToken;

    $this->withHeader('Authorization', "Bearer $token")
        ->getJson('/api/admin/notes')
        ->assertStatus(403);
});
