<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::view('/', 'finder')->name('finder');
Route::view('/owner', 'owner')->name('owner');
Route::view('/reset-password', 'reset')->name('password.reset');

// The link in the verification email. Signed, so it cannot be forged.
Route::get('/verify-email/{id}/{hash}', function (int $id, string $hash) {
    $user = User::findOrFail($id);
    abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403);

    if (! $user->hasVerifiedEmail()) {
        $user->markEmailAsVerified();
    }

    return redirect('/owner?verified=1');
})->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
