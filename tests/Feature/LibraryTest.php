<?php

use App\Models\LibraryBook;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;

uses(RefreshDatabase::class);

test('guests are redirected from the library', function () {
    $this->get('/library')->assertRedirect('/login');
});

test('the library lists the volumes a user owns', function () {
    $this->actingAs($user = User::factory()->create());

    LibraryBook::factory()->for($user)->create(['author' => 'Robert Adams', 'title' => 'Summer Nights, Walking']);

    Volt::test('library.index')
        ->assertSee('Robert Adams')
        ->assertSee('Summer Nights, Walking');
});

test('search filters by author, title or publisher', function () {
    $this->actingAs($user = User::factory()->create());

    LibraryBook::factory()->for($user)->create(['author' => 'Alec Soth', 'title' => 'Sleeping by the Mississippi', 'publisher' => 'MACK']);
    LibraryBook::factory()->for($user)->create(['author' => 'Sally Mann', 'title' => 'Immediate Family', 'publisher' => 'Aperture']);

    Volt::test('library.index')
        ->set('libQuery', 'mack')
        ->assertSee('Sleeping by the Mississippi')
        ->assertDontSee('Immediate Family');
});

test('sort switches between author and title order', function () {
    $this->actingAs($user = User::factory()->create());

    LibraryBook::factory()->for($user)->create(['author' => 'Zoe Strauss', 'title' => 'America']);
    LibraryBook::factory()->for($user)->create(['author' => 'Ansel Adams', 'title' => 'Yosemite']);

    $byAuthor = Volt::test('library.index')->set('libSort', 'author');
    expect($byAuthor->get('books')->pluck('author')->all())->toBe(['Ansel Adams', 'Zoe Strauss']);

    $byTitle = Volt::test('library.index')->set('libSort', 'title');
    expect($byTitle->get('books')->pluck('title')->all())->toBe(['America', 'Yosemite']);
});

test('adding a volume records it with fallback details', function () {
    $this->actingAs($user = User::factory()->create());

    Volt::test('library.index')
        ->set('vol.author', 'Daido Moriyama')
        ->set('vol.title', 'Record')
        ->call('saveVolume')
        ->assertDispatched('close-add-volume-modal');

    $volume = LibraryBook::sole();

    expect($volume->author)->toBe('Daido Moriyama')
        ->and($volume->title)->toBe('Record')
        ->and($volume->publisher)->toBe('Unknown publisher')
        ->and($volume->year)->toBeNull()
        ->and($volume->edition)->toBe('Edition not recorded')
        ->and($volume->condition)->toBe('Unrecorded')
        ->and($volume->acquired_at)->not->toBeNull()
        ->and($volume->isbn)->toBeNull();
});

test('a volume with neither author nor title is ignored', function () {
    $this->actingAs($user = User::factory()->create());

    Volt::test('library.index')
        ->set('vol.publisher', 'Steidl')
        ->call('saveVolume');

    expect(LibraryBook::count())->toBe(0);
});

test('adding a volume records the isbn and acquired date', function () {
    $this->actingAs($user = User::factory()->create());

    Volt::test('library.index')
        ->set('vol.author', 'Alec Soth')
        ->set('vol.title', 'Sleeping by the Mississippi')
        ->set('vol.isbn', '978-1-59711-131-7')
        ->set('vol.acquired_at', 'Jan 05 2025')
        ->call('saveVolume')
        ->assertHasNoErrors();

    $volume = LibraryBook::sole();

    expect($volume->isbn)->toBe('9781597111317')
        ->and($volume->acquired_at->format('M d Y'))->toBe('Jan 05 2025');
});

test('adding a volume rejects a malformed isbn, year and acquired date', function () {
    $this->actingAs($user = User::factory()->create());

    Volt::test('library.index')
        ->set('vol.author', 'Alec Soth')
        ->set('vol.isbn', 'not an isbn!')
        ->set('vol.year', 'abcd')
        ->set('vol.acquired_at', 'not a date')
        ->call('saveVolume')
        ->assertHasErrors(['vol.isbn', 'vol.year', 'vol.acquired_at']);

    expect(LibraryBook::count())->toBe(0);
});

test('a row can be edited inline', function () {
    $this->actingAs($user = User::factory()->create());

    $volume = LibraryBook::factory()->for($user)->create([
        'author' => 'Robert Adams',
        'title' => 'Summer Nights',
        'publisher' => 'Aperture',
        'year' => 2009,
    ]);

    Volt::test('library.index')
        ->call('startEdit', $volume->id)
        ->assertSet('editRow.author', 'Robert Adams')
        ->set('editRow.title', 'Summer Nights, Walking')
        ->set('editRow.publisher', 'Aperture Foundation')
        ->set('editRow.year', '2010')
        ->call('saveEdit')
        ->assertSet('editingId', null);

    expect($volume->fresh())
        ->title->toBe('Summer Nights, Walking')
        ->publisher->toBe('Aperture Foundation')
        ->year->toBe(2010);
});

test('an inline edit can set the isbn and acquired date, and rejects a malformed one', function () {
    $this->actingAs($user = User::factory()->create());

    $volume = LibraryBook::factory()->for($user)->create(['author' => 'Robert Adams', 'title' => 'Summer Nights']);

    Volt::test('library.index')
        ->call('startEdit', $volume->id)
        ->set('editRow.isbn', '1-59711-131-7')
        ->set('editRow.acquired_at', 'Jan 05 2025')
        ->call('saveEdit')
        ->assertSet('editingId', null);

    expect($volume->fresh())
        ->isbn->toBe('9781597111317')
        ->and($volume->fresh()->acquired_at->format('M d Y'))->toBe('Jan 05 2025');

    Volt::test('library.index')
        ->call('startEdit', $volume->id)
        ->set('editRow.acquired_at', 'not a date')
        ->call('saveEdit')
        ->assertHasErrors(['editRow.acquired_at'])
        ->assertSet('editingId', $volume->id);
});

test('a volume can be deleted', function () {
    $this->actingAs($user = User::factory()->create());

    $volume = LibraryBook::factory()->for($user)->create();

    Volt::test('library.index')->call('deleteVolume', $volume->id);

    expect(LibraryBook::find($volume->id))->toBeNull();
});

test('an inline edit that clears author and title is rejected', function () {
    $this->actingAs($user = User::factory()->create());

    $volume = LibraryBook::factory()->for($user)->create(['author' => 'Robert Adams', 'title' => 'Summer Nights']);

    Volt::test('library.index')
        ->call('startEdit', $volume->id)
        ->set('editRow.author', '')
        ->set('editRow.title', '')
        ->call('saveEdit')
        ->assertHasErrors('editRow')
        ->assertSet('editingId', $volume->id);

    expect($volume->fresh()->title)->toBe('Summer Nights');
});

test('a user only sees their own volumes', function () {
    $this->actingAs($user = User::factory()->create());

    LibraryBook::factory()->for($user)->create(['title' => 'Mine', 'publisher' => 'MACK', 'acquired_at' => null]);
    LibraryBook::factory()->create(['title' => 'Someone Elses', 'publisher' => 'Steidl', 'acquired_at' => now()]);

    Volt::test('library.index')
        ->assertSee('Mine')
        ->assertDontSee('Someone Elses')
        ->assertSee('1 volume')
        ->assertSee('1 publisher')
        ->assertSee('newest —');
});

test("another user's volume cannot be opened, edited or deleted", function () {
    $volume = LibraryBook::factory()->create(['title' => 'Someone Elses']);

    $this->actingAs(User::factory()->create());

    Volt::test('library.index')
        ->call('startEdit', $volume->id)
        ->assertSet('editingId', null)
        ->set('editingId', $volume->id)
        ->set('editRow.title', 'Hijacked')
        ->call('saveEdit')
        ->call('deleteVolume', $volume->id);

    expect($volume->fresh()->title)->toBe('Someone Elses');
});

test('an added volume belongs to the signed-in user', function () {
    $this->actingAs($user = User::factory()->create());

    Volt::test('library.index')->set('vol.title', 'Record')->call('saveVolume');

    expect(LibraryBook::sole()->user_id)->toBe($user->id);
});

test('adding a volume rejects an isbn with a wrong check digit or one already owned', function (string $isbn) {
    $this->actingAs($user = User::factory()->create());
    LibraryBook::factory()->for($user)->create(['isbn' => '9781597111317']);

    Volt::test('library.index')
        ->set('vol.title', 'Record')
        ->set('vol.isbn', $isbn)
        ->call('saveVolume')
        ->assertHasErrors('vol.isbn')
        ->assertNotDispatched('close-add-volume-modal');

    expect(LibraryBook::count())->toBe(1);
})->with(['978-1-59711-131-9', '978-1-59711-131-7', '1-59711-131-7']);

test('an inline edit cannot take the isbn of another owned volume', function () {
    $this->actingAs($user = User::factory()->create());
    LibraryBook::factory()->for($user)->create(['isbn' => '9781597111317']);
    $volume = LibraryBook::factory()->for($user)->create(['isbn' => null]);

    Volt::test('library.index')
        ->call('startEdit', $volume->id)
        ->set('editRow.isbn', '978-1-59711-131-7')
        ->call('saveEdit')
        ->assertHasErrors('editRow.isbn');

    expect($volume->fresh()->isbn)->toBeNull();
});

test('an older unvalidated isbn does not block editing other fields', function () {
    $this->actingAs($user = User::factory()->create());
    $volume = LibraryBook::factory()->for($user)->create(['isbn' => '123-456']);

    Volt::test('library.index')
        ->call('startEdit', $volume->id)
        ->set('editRow.title', 'Retitled')
        ->call('saveEdit')
        ->assertHasNoErrors();

    expect($volume->fresh())->title->toBe('Retitled')->isbn->toBe('123-456');
});
