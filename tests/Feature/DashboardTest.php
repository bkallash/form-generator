<?php

use App\Models\User;
use App\Models\Form;
use App\Models\Submission;
use App\Jobs\GenerateIntelligenceDataJob;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('redirects unauthenticated users to login page', function () {
    $this->get('/dashboard')
        ->assertRedirect('/login');
});

it('renders default dashboard view with expected optimized data and stats', function () {
    $user = User::factory()->create();
    $form = Form::create([
        'user_id' => $user->id,
        'title' => 'Form 1',
        'slug' => 'form-1',
        'schema' => ['pages' => []],
        'is_active' => true,
    ]);

    Submission::create([
        'form_id' => $form->id,
        'content' => [],
        'ip_address' => '127.0.0.1',
    ]);

    $response = $this->actingAs($user)
        ->get('/dashboard');

    $response->assertOk()
        ->assertViewIs('dashboard')
        ->assertViewHasAll([
            'totalForms' => 1,
            'activeForms' => 1,
            'totalSubmissions' => 1,
            'thisWeekSubmissions' => 1,
            'aiDigest',
            'formHealthMap',
            'alertCacheKey',
        ])
        ->assertViewMissing('forms')
        ->assertViewMissing('submissions')
        ->assertViewMissing('userFormsSimple');

    $response->assertSee('Welcome');
    $response->assertSee('back');
    $response->assertSee('Total Forms');
    $response->assertSee('Submissions');
});

it('renders forms view with paginated forms only', function () {
    $user = User::factory()->create();
    Form::create([
        'user_id' => $user->id,
        'title' => 'Form A',
        'slug' => 'form-a',
        'schema' => ['pages' => []],
        'is_active' => true,
    ]);

    $response = $this->actingAs($user)
        ->get('/dashboard?view=forms');

    $response->assertOk()
        ->assertViewIs('dashboard')
        ->assertViewHas('forms')
        ->assertViewMissing('totalForms')
        ->assertViewMissing('submissions')
        ->assertViewMissing('formHealthMap');

    $response->assertSee('Your');
    $response->assertSee('Forms');
    $response->assertSee('Form A');
});

it('renders submissions view with submissions and simple forms list only', function () {
    $user = User::factory()->create();
    $form = Form::create([
        'user_id' => $user->id,
        'title' => 'Form B',
        'slug' => 'form-b',
        'schema' => ['pages' => []],
        'is_active' => true,
    ]);

    $submission = Submission::create([
        'form_id' => $form->id,
        'content' => ['field_1' => 'Test answer'],
        'ip_address' => '127.0.0.1',
    ]);

    $response = $this->actingAs($user)
        ->get('/dashboard?view=submissions');

    $response->assertOk()
        ->assertViewIs('dashboard')
        ->assertViewHasAll([
            'submissions',
            'userFormsSimple',
        ])
        ->assertViewMissing('forms')
        ->assertViewMissing('totalForms')
        ->assertViewMissing('formHealthMap');

    $response->assertSee('Form');
    $response->assertSee('Submissions');
    $response->assertSee('Form B');
});

it('dispatches background intelligence generation and handles polling endpoint', function () {
    \Illuminate\Support\Facades\Cache::flush();
    \Illuminate\Support\Facades\Bus::fake();

    $user = User::factory()->create();

    // 1. Initial hit should trigger the background job
    $response = $this->actingAs($user)
        ->get('/dashboard');

    $response->assertOk();
    \Illuminate\Support\Facades\Bus::assertDispatched(GenerateIntelligenceDataJob::class);

    // 2. Test the polling endpoint
    $response = $this->actingAs($user)
        ->get('/dashboard/intelligence');

    $response->assertOk()
        ->assertJsonStructure([
            'status',
            'aiAlerts',
            'aiDigest',
            'alertCacheKey',
        ])
        ->assertJson([
            'status' => 'loading',
        ]);
});

it('renders the mobile navigation on the dashboard and the form builder', function () {
    $user = User::factory()->create();
    $form = Form::create([
        'user_id' => $user->id,
        'title' => 'Form C',
        'slug' => 'form-c',
        'schema' => ['pages' => [
            ['title' => 'One', 'fields' => [['id' => 'field_1', 'type' => 'text', 'label' => 'A', 'required' => false]]],
            ['title' => 'Two', 'fields' => [['id' => 'field_2', 'type' => 'text', 'label' => 'B', 'required' => false]]],
        ]],
    ]);

    $this->actingAs($user)->get('/dashboard')
        ->assertOk()
        ->assertSee('aria-controls="sidebar"', false);

    // The builder hides the dashboard chrome and shows panel tabs with the field count across pages
    $this->actingAs($user)->get("/forms/{$form->id}/edit")
        ->assertOk()
        ->assertDontSee('aria-controls="sidebar"', false)
        ->assertSee('Form (2)');
});

it('returns to the same filtered page after deleting a submission or updating a form', function () {
    $user = User::factory()->create();
    foreach (range(1, 11) as $i) {
        $form = Form::create(['user_id' => $user->id, 'title' => "F{$i}", 'slug' => "f{$i}", 'schema' => ['pages' => []]]);
    }
    foreach (range(1, 17) as $ignored) {
        Submission::create(['form_id' => $form->id, 'content' => ['a' => 'needle'], 'ip_address' => '127.0.0.1']);
    }
    $this->actingAs($user);
    $list = ['view' => 'submissions', 'sform' => $form->id, 'ssearch' => 'needle', 'spage' => 2];
    $deleteFirst = fn () => $this->delete($this->get(route('dashboard', $list))->viewData('submissionRows')->first()['deleteUrl']);

    $deleteFirst()->assertRedirect(route('dashboard', $list));
    $deleteFirst();
    // Page 2 is now empty: fall back to page 1, still filtered
    $this->get(route('dashboard', $list))->assertRedirect(route('dashboard', ['view' => 'submissions', 'sform' => $form->id, 'ssearch' => 'needle', 'spage' => 1]));

    $this->patch(route('forms.deactivate', $form), ['page' => 2])
        ->assertRedirect(route('dashboard', ['view' => 'forms', 'page' => 2]));
});

it('refreshes dashboard totals as soon as a submission arrives', function () {
    $user = User::factory()->create();
    $form = Form::create(['user_id' => $user->id, 'title' => 'F', 'slug' => 'f', 'schema' => ['pages' => []]]);
    $this->actingAs($user)->get('/dashboard')->assertViewHas('totalSubmissions', 0);

    Submission::create(['form_id' => $form->id, 'content' => [], 'ip_address' => '127.0.0.1']);

    $this->get('/dashboard')->assertViewHas('totalSubmissions', 1);
});
