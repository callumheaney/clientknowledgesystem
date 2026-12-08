<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Collection;
use App\Models\Guide;
use App\Models\GuideFeedback;
use App\Models\GuideRevision;
use App\Models\Organisation;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('admin/dashboard', [
            'stats' => [
                'organisations' => Organisation::count(),
                'contacts' => User::whereNotNull('organisation_id')->count(),
                'collections' => Collection::count(),
                'published' => Guide::published()->count(),
                'drafts' => Guide::where('status', Guide::STATUS_DRAFT)->count(),
                'mcp_users' => User::where('mcp_enabled', true)->count(),
            ],
            'recentEdits' => GuideRevision::with(['guide:id,title,collection_id', 'user:id,name'])
                ->latest('id')
                ->limit(10)
                ->get()
                ->filter(fn ($r) => $r->guide)
                ->map(fn ($r) => [
                    'id' => $r->id,
                    'guide_id' => $r->guide_id,
                    'title' => $r->guide->title,
                    'user' => $r->user?->name,
                    'source' => $r->source,
                    'created_at' => $r->created_at->toIso8601String(),
                ])->values(),
            'feedback' => GuideFeedback::with(['guide:id,title', 'user:id,name,organisation_id', 'user.organisation:id,name'])
                ->latest('updated_at')
                ->limit(10)
                ->get()
                ->filter(fn ($f) => $f->guide)
                ->map(fn ($f) => [
                    'id' => $f->id,
                    'guide_id' => $f->guide_id,
                    'title' => $f->guide->title,
                    'helpful' => $f->helpful,
                    'comment' => $f->comment,
                    'user' => $f->user?->name,
                    'organisation' => $f->user?->organisation?->name,
                    'updated_at' => $f->updated_at->toIso8601String(),
                ])->values(),
        ]);
    }
}
