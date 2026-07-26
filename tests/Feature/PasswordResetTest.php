<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

/**
 * Request a reset link for the given user and return the token from the notification.
 */
function requestPasswordResetToken(User $user): string
{
    Notification::fake();

    test()->post(route('password.email'), ['email' => $user->email]);

    $token = null;

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token) {
        $token = $notification->token;

        return true;
    });

    return $token;
}

test('forgot password screen can be rendered', function () {
    $this->get(route('password.request'))->assertOk();
});

test('a password reset link can be requested', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email])
        ->assertSessionHas('status');

    Notification::assertSentTo($user, ResetPassword::class);
});

test('reset password screen can be rendered', function () {
    $user = User::factory()->create();

    $token = requestPasswordResetToken($user);

    $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
        ->assertOk()
        ->assertSee($token, escape: false)
        ->assertSee($user->email);
});

test('passwords can be reset with a valid token', function () {
    $user = User::factory()->create();

    $token = requestPasswordResetToken($user);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'my-new-password',
        'password_confirmation' => 'my-new-password',
    ])->assertRedirect(route('login'));

    expect(Hash::check('my-new-password', $user->fresh()->password))->toBeTrue();
});

test('passwords cannot be reset with an invalid token', function () {
    $user = User::factory()->create();

    requestPasswordResetToken($user);

    $this->post(route('password.update'), [
        'token' => 'an-invalid-token',
        'email' => $user->email,
        'password' => 'my-new-password',
        'password_confirmation' => 'my-new-password',
    ])->assertSessionHasErrors('email');

    expect(Hash::check('my-new-password', $user->fresh()->password))->toBeFalse();
});
