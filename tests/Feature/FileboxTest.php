<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Mmerlijn\Filebox\FileboxManager;

beforeEach(function () {
    Storage::fake('local');
    Gate::define('filebox.access', fn ($user = null) => true);
    expect(Gate::allows('filebox.access'))->toBeTrue();
});

it('blocks requests when the access gate denies them', function () {
    Gate::define('filebox.access', fn ($user = null) => false);

    $this->getJson(route('filebox.index'))->assertForbidden();
});

it('provides a human-readable upload size limit', function () {
    $response = $this->getJson(route('filebox.index'))->assertOk();

    expect($response->json('maxUploadSize'))
        ->toMatch('/^(?:\d+(?:,\d)? (?:GB|MB|KB)|\d+ bytes|geen limiet ingesteld)$/');
});

it('uploads and streams a file with its original safe name', function () {
    $upload = UploadedFile::fake()->createWithContent('my report.txt', 'hello');

    $this->post(route('filebox.upload'), [
        'path' => '',
        'files' => [$upload],
    ], ['Accept' => 'application/json'])->assertCreated()
        ->assertJsonPath('files.0.name', 'my report.txt');

    $download = $this->get(route('filebox.download', ['path' => 'my report.txt']));
    $download->assertOk()->assertDownload('my report.txt');
    expect($download->streamedContent())->toBe('hello');
});

it('creates folders and rejects path traversal', function () {
    $this->postJson(route('filebox.create-directory'), ['path' => '', 'name' => 'Invoices'])
        ->assertCreated()
        ->assertJsonPath('path', 'Invoices');

    expect(fn () => app(FileboxManager::class)->listing('../outside'))
        ->toThrow(InvalidArgumentException::class);
});

it('keeps the root and only prunes expired files when not in dry-run mode', function () {
    Storage::disk('local')->put('filebox-tests/old.txt', 'old');
    Storage::disk('local')->put('filebox-tests/new.txt', 'new');
    $oldFile = storage_path('framework/testing/disks/local/filebox-tests/old.txt');
    touch($oldFile, now()->subDays(101)->timestamp);

    $this->artisan('filebox:prune', ['--dry-run' => true])
        ->expectsOutput('1 bestand(en) zouden worden verwijderd.')
        ->assertSuccessful();
    Storage::disk('local')->assertExists('filebox-tests/old.txt');

    $this->artisan('filebox:prune')->assertSuccessful();
    Storage::disk('local')->assertMissing('filebox-tests/old.txt');
    Storage::disk('local')->assertExists('filebox-tests/new.txt');
    expect(Storage::disk('local')->directoryExists('filebox-tests'))->toBeTrue();
});

it('numbers duplicate upload names automatically', function () {
    $this->post(route('filebox.upload'), [
        'files' => [
            UploadedFile::fake()->createWithContent('notes.txt', 'first'),
            UploadedFile::fake()->createWithContent('notes.txt', 'second'),
        ],
    ], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('files.1.name', 'notes (2).txt');
});
