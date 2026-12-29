<?php

declare(strict_types=1);

use Duo\Prototypes\Demo\Client;
use Duo\Prototypes\Demo\Doctor;
use Duo\Prototypes\Demo\Speciality;
use Duo\Prototypes\Testing\WireClient;

// Prototype 0.11: dialogs opened from dialogs, with a form in each.

function openPrototype(string $uri = '/'): WireClient
{
    return (new WireClient)->open($uri);
}

function openThree(): WireClient
{
    return openPrototype()
        ->send(calls: [['openDialog', ['edit', '1', 0]]], island: 'dialogs')
        ->send(['dialogData.0.name' => 'Typed but not saved'], [['openDialog', ['doctor_id', null, 1]]], 'dialogs')
        ->send(['dialogData.1.name' => 'Dr New'], [['openDialog', ['speciality_id', null, 2]]], 'dialogs');
}

it('fills the first dialog from the record', function () {
    $client = openPrototype()->send(calls: [['openDialog', ['edit', '1', 0]]], island: 'dialogs');

    expect($client->get('dialogData.0.name'))->toBe(Client::find(1)->name)
        ->and(substr_count($client->html, '<dialog'))->toBe(1);
});

it('keeps what was typed in every dialog underneath', function () {
    $client = openThree();

    expect(substr_count($client->html, '<dialog'))->toBe(3)
        ->and($client->get('dialogData.0.name'))->toBe('Typed but not saved')
        ->and($client->get('dialogData.1.name'))->toBe('Dr New')
        ->and(Client::find(1)->name)->not->toBe('Typed but not saved');
});

it('passes each result down to the dialog that asked for it, then saves', function () {
    $client = openThree()->send(['dialogData.2.name' => 'Surgery'], [['submitDialog', [2]]], 'dialogs');
    $speciality = Speciality::query()->where('name', 'Surgery')->sole();

    expect($client->get('dialogs'))->toHaveCount(2)
        ->and($client->get('dialogData.1.speciality_id'))->toBe((string) $speciality->getKey())
        ->and($client->get('dialogData.1.name'))->toBe('Dr New');

    $client->send(calls: [['submitDialog', [1]]], island: 'dialogs');
    $doctor = Doctor::query()->where('name', 'Dr New')->sole();

    expect($client->get('dialogs'))->toHaveCount(1)
        ->and($client->get('dialogData.0.doctor_id'))->toBe((string) $doctor->getKey())
        ->and($doctor->clinic_id)->toBe(1);

    $client->send(calls: [['submitDialog', [0]]], island: 'dialogs');

    expect($client->get('dialogs'))->toBe([])
        ->and(Client::find(1))->name->toBe('Typed but not saved')->doctor_id->toBe($doctor->getKey())
        // The table is drawn again in the same reply, with the new name in it.
        ->and($client->html)->toContain('Typed but not saved')
        ->and($client->rows())->toHaveCount(50);
});

it('shows errors only in the dialog that was submitted', function () {
    $client = openThree()->send(calls: [['submitDialog', [2]]], island: 'dialogs');

    expect($client->get('dialogs'))->toHaveCount(3)
        ->and(substr_count($client->html, 'aria-invalid'))->toBe(1)
        ->and($client->html)->toContain('The speciality field is required.')
        ->and(collect($client->effects['dispatches'])->firstWhere('name', 'duo-invalid')['params'])->toBe(['depth' => 2])
        ->and(Speciality::query()->count())->toBe(3);

    // Cancelling that dialog takes its errors with it and leaves the other two alone.
    $client->send(calls: [['closeDialog', [2]]], island: 'dialogs');

    expect($client->get('dialogs'))->toHaveCount(2)
        ->and($client->html)->not->toContain('aria-invalid')
        ->and($client->get('dialogData.1.name'))->toBe('Dr New');
});

it('opens one dialog for a double click and saves once for a double submit', function () {
    $client = openPrototype()->send(calls: [['openDialog', ['create', null, 0]], ['openDialog', ['create', null, 0]]], island: 'dialogs');
    expect($client->get('dialogs'))->toHaveCount(1);

    $before = Client::query()->count();
    $client->send(['dialogData.0.name' => 'Once Only', 'dialogData.0.status' => 'active'], [['submitDialog', [0]], ['submitDialog', [0]]], 'dialogs');

    expect(Client::query()->count())->toBe($before + 1);
});

it('only submits the dialog on top', function () {
    $client = openThree()->send(calls: [['submitDialog', [0]]], island: 'dialogs');

    expect($client->get('dialogs'))->toHaveCount(3)->and(Client::find(1)->name)->not->toBe('Typed but not saved');
});

it('refuses a browser that edits the stack', function (array $updates) {
    $client = openPrototype()->send(calls: [['openDialog', ['edit', '1', 0]]], island: 'dialogs');
    $client->send([...$updates, 'dialogData.0.name' => 'Stolen'], [['submitDialog', [0]]], 'dialogs');

    expect($client->status)->not->toBe(200)->and(Client::query()->where('name', 'Stolen')->exists())->toBeFalse();
})->with([
    'another record' => [['dialogs.0.record' => '121']],
    'another action' => [['dialogs.0.action' => 'delete']],
    'the whole stack' => [['dialogs' => []]],
]);

it('saves only the fields the dialog declares, with allowed values', function () {
    $client = openPrototype()->send(calls: [['openDialog', ['edit', '1', 0]]], island: 'dialogs');

    $client->send(['dialogData.0.clinic_id' => 2, 'dialogData.0.name' => 'Fine'], [['submitDialog', [0]]], 'dialogs');
    expect(Client::find(1))->name->toBe('Fine')->clinic_id->toBe(1);

    // Doctor 9 belongs to the other clinic, so it isn't among the options.
    $client->send(calls: [['openDialog', ['edit', '1', 0]]], island: 'dialogs')
        ->send(['dialogData.0.doctor_id' => '9'], [['submitDialog', [0]]], 'dialogs');
    expect($client->html)->toContain('The selected doctor is invalid.')->and(Client::find(1)->doctor_id)->not->toBe(9);
});

it('checks permission again when submitting', function () {
    $client = openPrototype()->send(calls: [['openDialog', ['delete', '1', 0]]], island: 'dialogs');

    // Someone else makes the client active while the dialog is open. Active clients can't be deleted.
    Client::query()->whereKey(1)->update(['status' => 'active']);
    $client->send(calls: [['submitDialog', [0]]], island: 'dialogs');

    expect($client->status)->toBe(403)->and(Client::find(1))->not->toBeNull();
});

it('hides and refuses a nested dialog the user may not open', function () {
    $client = openPrototype('/?as=staff')
        ->send(calls: [['openDialog', ['edit', '1', 0]]], island: 'dialogs')
        ->send(calls: [['openDialog', ['doctor_id', null, 1]]], island: 'dialogs');

    expect($client->html)->toContain('New doctor')->not->toContain('New speciality');

    $client->send(calls: [['openDialog', ['speciality_id', null, 2]]], island: 'dialogs');
    expect($client->status)->toBe(403);
});
