<?php

namespace App\Http\Controllers;

use App\Models\Franchise;
use App\Models\Language;
use App\Models\Movie;
use App\Models\Quality;
use App\Services\HotTitleService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FranchiseController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim($request->string('q', '')->toString());

        $collections = Franchise::query()
            ->whereHas('movies', fn ($query) => $query->published())
            ->withCount(['movies' => fn ($query) => $query->published()])
            ->with(['movies' => fn ($query) => $query->published()->orderBy('release_year')->limit(1)])
            ->when($q !== '', fn ($query) => $query->where('name', 'like', "%{$q}%"))
            ->orderByDesc('movies_count')
            ->orderBy('name')
            ->paginate(24)
            ->withQueryString();

        return view('collections.index', compact('collections', 'q'));
    }

    public function show(Franchise $franchise): View
    {
        $cardWith = ['torrents'];
        if ($userId = auth()->id()) {
            $cardWith['ratings'] = fn ($query) => $query->where('user_id', $userId);
        }

        $movies = Movie::published()
            ->where('franchise_id', $franchise->id)
            ->with($cardWith)
            ->withAvg('ratings', 'score')
            ->withCount('ratings')
            ->orderBy('release_year')
            ->orderBy('id')
            ->get();

        abort_if($movies->isEmpty(), 404);
        $franchise->setRelation('movies', $movies);

        $cardLanguages = Language::query()->get()->keyBy('code');
        $cardQualityPriorities = Quality::query()->pluck('sort_order', 'name')->all();
        $hotMovieIds = app(HotTitleService::class)->activeIds()['movies'] ?? [];

        return view('collections.show', compact('franchise', 'movies', 'cardLanguages', 'cardQualityPriorities', 'hotMovieIds'));
    }
}
