<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Organisation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ViewAsController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate(['organisation_id' => ['required', 'exists:organisations,id']]);

        $request->session()->put('portal.organisation_id', (int) $data['organisation_id']);

        return to_route('home')->with('success', 'Now viewing the knowledge base as '.Organisation::find($data['organisation_id'])->name.'.');
    }
}
