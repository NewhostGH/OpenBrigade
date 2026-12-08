<?php

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;

beforeEach(function () {
    $this->withoutMiddleware(ValidateCsrfToken::class);
});

test('the absence declaration + validation routes are registered', function () {
    expect(route('unavailability.index', ['modal' => 'add']))->toContain('/planning/absences?modal=add');
    expect(route('unavailability.store'))->toContain('/planning/absences');
    expect(route('unavailability.decide', 1))->toContain('/planning/absences/1/decide');
    expect(route('unavailability.cancel', 1))->toContain('/planning/absences/1/cancel');
});

test('the repos routes are registered', function () {
    expect(route('repos.index'))->toContain('/planning/rest');
    expect(route('repos.save'))->toContain('/planning/rest');
});

test('unauthenticated users are redirected from the new planning screens to login', function () {
    $this->get('/planning/absences?modal=add')->assertRedirect('/login');
    $this->post('/planning/absences')->assertRedirect('/login');
    $this->post('/planning/absences/1/decide')->assertRedirect('/login');
    $this->get('/planning/rest')->assertRedirect('/login');
    $this->post('/planning/rest')->assertRedirect('/login');
});
