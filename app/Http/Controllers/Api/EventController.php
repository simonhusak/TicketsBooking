<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EventResource;
use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class EventController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $page = $request->integer('page', 1);

        $events = Cache::remember("events.page.{$page}", 60, function () use ($page) {
            return Event::with([
                    'organizer',
                    'ticketCategories' => fn ($q) => $q->orderBy('price_cents'),
                ])
                ->orderBy('starts_at')
                ->paginate(15, ['*'], 'page', $page);
        });

        return EventResource::collection($events)->response();
    }
}
