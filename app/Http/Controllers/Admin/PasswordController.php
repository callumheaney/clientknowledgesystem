<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

/**
 * Admins' own password (optional: they can always sign in with an emailed code).
 */
class PasswordController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->validate([
            'current_password' => [$user->hasPassword() ? 'required' : 'nullable', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(12)],
        ]);

        $user->password = $request->string('password')->toString();
        $user->save();

        return back()->with('success', 'Password saved. You can now sign in with it as well as with emailed codes.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validate(['current_password' => ['required', 'current_password']]);

        $request->user()->forceFill(['password' => null])->save();

        return back()->with('success', 'Password removed. You\'ll sign in with emailed codes.');
    }
}
