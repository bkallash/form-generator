<?php

use App\Models\Form;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;

uses(RefreshDatabase::class);

function simpleForm(User $user, string $slug = 'simple'): Form
{
    return Form::create([
        'user_id' => $user->id,
        'title' => $slug,
        'slug' => $slug,
        'schema' => ['pages' => [['title' => 'P', 'fields' => [
            ['id' => 'field_a', 'type' => 'text', 'label' => 'A', 'required' => false],
        ]]]],
    ]);
}

function answer(Form $form, ?string $value = null): Submission
{
    return Submission::create(['form_id' => $form->id, 'content' => ['field_a' => $value], 'ip_address' => '127.0.0.1']);
}

it('locks login after five wrong passwords from one address', function () {
    $user = User::factory()->create(['password' => 'right-password']);

    foreach (range(1, 5) as $ignored) {
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
    }

    $this->post('/login', ['email' => strtoupper($user->email), 'password' => 'right-password'])->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->travel(61)->seconds();
    $this->post('/login', ['email' => $user->email, 'password' => 'right-password'])->assertRedirect(route('dashboard'));
});

it('locks login after thirty wrong passwords even when the address changes', function () {
    $user = User::factory()->create(['password' => 'right-password']);

    foreach (range(1, 30) as $i) {
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'], ['X-Real-IP' => "10.0.0.{$i}"]);
    }

    $this->post('/login', ['email' => $user->email, 'password' => 'right-password'], ['X-Real-IP' => '10.0.1.1']);
    $this->assertGuest();
});

it('strips html and script links from AI insights', function () {
    $user = User::factory()->create();
    $form = simpleForm($user);
    $form->update(['ai_insights' => "**Good** <img src=x onerror=alert(1)> [x](javascript:alert(2))"]);

    $this->actingAs($user)->get("/dashboard?view=analytics&form={$form->id}")
        ->assertSee('<strong>Good</strong>', false)
        ->assertDontSee('<img src=x', false)
        ->assertDontSee('href="javascript:', false);
});

it('requires the signed render time on offline sync but accepts old ones', function () {
    $form = simpleForm(User::factory()->create());
    $body = ['fields' => ['field_a' => 'hello']];
    $weekOld = Crypt::encryptString((string) now()->subWeek()->timestamp);

    // Must not be a 4xx: service workers delete the saved answers on those
    $this->postJson('/f/simple/sync', $body)->assertStatus(503);
    $this->postJson('/f/simple/sync', $body + ['_hp_time' => 'forged'])->assertStatus(503);
    $this->postJson('/f/simple/sync', $body + ['_hp_time' => $weekOld, '_hp_website' => 'bot'])->assertStatus(503);
    expect(Submission::count())->toBe(0);

    $this->postJson('/f/simple/sync', $body + ['_hp_time' => $weekOld])->assertOk();
    expect($form->submissions()->first()->content)->toBe(['field_a' => 'hello']);
});

it('neutralises formulas in the CSV export but keeps numbers and phones', function () {
    $user = User::factory()->create();
    $form = simpleForm($user);
    foreach (['=1+1', '+cmd|x', '@SUM(A1)', '-5.2', '+1 (555) 123-4567', 'a=b'] as $value) {
        answer($form, $value);
    }

    $csv = $this->actingAs($user)->get('/submissions/export')->streamedContent();
    $values = array_map(fn ($line) => str_getcsv($line)[3], array_slice(explode("\n", trim($csv)), 1));

    expect($values)->toEqualCanonicalizing(["'=1+1", "'+cmd|x", "'@SUM(A1)", '-5.2', '+1 (555) 123-4567', 'a=b']);
});
