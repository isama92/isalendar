<?php

use Illuminate\Support\Facades\DB;

use function Tests\Helpers\eventFactory;
use function Tests\Helpers\eventTemplateFactory;

uses()->group('migrations');

beforeEach(function (): void {
    test()->migration = require database_path('migrations/2026_12_29_141252_sanitize_stored_event_descriptions.php');
});

it('sanitizes stored event descriptions without changing timestamps', function (array $state): void {
    $event = eventFactory()->create([
        'description' => '<p onclick="alert(1)">Hi</p>',
        'updated_at' => '2025-01-15 10:00:00',
        ...$state,
    ]);

    test()->migration->up();

    $row = DB::table('events')->find($event->id);

    expect($row->description)->toBe('<p>Hi</p>')
        ->and($row->updated_at)->toBe('2025-01-15 10:00:00');
})->with([
    'active' => [[]],
    'soft deleted' => [['deleted_at' => '2025-01-16 10:00:00']],
    'marked for deletion' => [['marked_for_deletion_at' => '2025-01-16 10:00:00']],
]);

it('sanitizes stored event template descriptions', function (): void {
    $eventTemplate = eventTemplateFactory()->create([
        'event_description' => '<p onclick="alert(1)">Hi</p>',
    ]);

    test()->migration->up();

    expect($eventTemplate->fresh()->event_description)->toBe('<p>Hi</p>');
});

it('leaves safe and empty descriptions unchanged', function (?string $description): void {
    $event = eventFactory()->create(['description' => $description]);

    test()->migration->up();

    expect($event->fresh()->description)->toBe($description);
})->with([
    'plain text' => 'Ben & Jerry @ 10:00',
    'safe markup' => '<p>Hi</p>',
    'null' => [null],
]);
