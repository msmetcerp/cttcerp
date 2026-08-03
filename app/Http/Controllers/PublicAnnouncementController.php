<?php

namespace App\Http\Controllers;

use App\Models\Centre;
use App\Support\CurrentAnnouncementBoard;
use Illuminate\Http\Request;

class PublicAnnouncementController extends Controller
{
    public function index(Request $request)
    {
        $selectedIds = CurrentAnnouncementBoard::centreIdsFromRequest($request) ?? [];

        // Building chooser: /current-announcement?choose
        if ($request->query->has('choose')) {
            $centers = Centre::query()
                ->where('show_on_announcement', true)
                ->orderBy('name')
                ->get(['id', 'name', 'code', 'city']);

            return view('public.announcement-choose', [
                'centers' => $centers,
                'selectedIds' => $selectedIds,
            ]);
        }

        // Only centres with "Show on current announcement" enabled.
        // When centres=… is provided, only those columns are shown.
        $board = CurrentAnnouncementBoard::build(
            $selectedIds === [] ? null : $selectedIds,
            announcementEnabledOnly: true
        );
        $centers = $board['centers'];
        $dataByCentre = $board['dataByCentre'];
        $now = $board['now'];

        if ($request->ajax()) {
            $centre = $centers->firstWhere('id', (int) $request->query('centre_id'))
                ?? $centers->first();

            if (! $centre) {
                return response('', 404);
            }

            return view('public.partials.announcement_column', [
                'centre' => $centre,
                'dataByCentre' => $dataByCentre,
                'now' => $now,
                'showChooseButton' => $request->boolean('is_last'),
                'selectedIds' => $selectedIds === [] ? $centers->pluck('id')->all() : $selectedIds,
            ]);
        }

        return view('public.announcements', [
            'centers' => $centers,
            'dataByCentre' => $dataByCentre,
            'now' => $now,
            'selectedIds' => $selectedIds,
        ]);
    }
}
