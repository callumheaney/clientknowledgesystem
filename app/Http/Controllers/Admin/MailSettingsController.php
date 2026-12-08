<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\TestMail;
use App\Support\MailSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class MailSettingsController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $current = MailSettings::get();

        $data = $request->validate([
            'postmark_enabled' => ['required', 'boolean'],
            'postmark_token' => [
                Rule::requiredIf(fn () => $request->boolean('postmark_enabled') && ($request->boolean('remove_token') || blank($current['postmark_token']))),
                'nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9-]+$/',
            ],
            'postmark_stream' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9_-]+$/'],
            'from_address' => [$request->boolean('postmark_enabled') ? 'required' : 'nullable', 'email', 'max:255'],
            'from_name' => ['nullable', 'string', 'max:255'],
            'remove_token' => ['boolean'],
        ], [
            'postmark_token.regex' => 'That doesn\'t look like a Postmark Server API token.',
            'postmark_token.required' => 'Enter your Postmark Server API token to turn Postmark on.',
            'from_address.required' => 'Postmark needs a From address that matches a verified sender signature or domain.',
        ]);

        $removing = $request->boolean('remove_token') && blank($data['postmark_token'] ?? null);

        $values = collect($data)->only(['postmark_enabled', 'postmark_stream', 'from_address', 'from_name'])->all();

        // A blank token field means "keep the saved one".
        if ($removing) {
            $values['postmark_token'] = null;
        } elseif (filled($data['postmark_token'] ?? null)) {
            $values['postmark_token'] = $data['postmark_token'];
        }

        MailSettings::save($values);

        return back()->with('success', $data['postmark_enabled'] ? 'Email settings saved. Emails now go through Postmark.' : 'Email settings saved.');
    }

    public function test(Request $request): RedirectResponse
    {
        $data = $request->validate(['to' => ['required', 'email', 'max:255']]);
        $via = MailSettings::usingPostmark() ? 'Postmark ('.MailSettings::HOST.')' : 'the "'.config('mail.default').'" mailer from .env';

        try {
            Mail::to($data['to'])->send(new TestMail($via));
        } catch (Throwable $e) {
            report($e);

            throw ValidationException::withMessages([
                'to' => 'The test email couldn\'t be sent: '.str($e->getMessage())->squish()->limit(300),
            ]);
        }

        return back()->with('success', "Test email sent to {$data['to']} via {$via}.");
    }
}
