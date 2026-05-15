<?php

namespace App\Http\Controllers;

use App\Models\Centre;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\Form;
use App\Models\FormSubmission;
use Illuminate\Http\Request;
use Carbon\Carbon;

class PublicAnnouncementController extends Controller
{
    public function index(Request $request)
    {
        $centerId = $request->query('centre_id');
        
        if ($centerId) {
            $centers = Centre::with('rooms')->where('id', $centerId)->get();
        } else {
            $centers = Centre::with('rooms')->get();
        }

        $now = Carbon::now();
        $today = $now->format('l'); 
        $currentTime = $now->format('H:i:s');
        $todayDate = $now->toDateString();

        // Fetch "CTTC Capacity Planning" form and its submissions for today
        $capacityForm = Form::where('slug', 'cttc-capacity-planning')->first();
        $formSubmissions = [];
        if ($capacityForm) {
            $formSubmissions = FormSubmission::where('form_id', $capacityForm->id)
                ->whereDate('created_at', $todayDate)
                ->orderBy('created_at', 'desc')
                ->get();
        }

        $submissionsByRoom = [];
        foreach ($formSubmissions as $submission) {
            $roomName = $submission->content['q_0'] ?? null;
            if ($roomName) {
                $submissionsByRoom[$roomName][] = $submission;
            }
        }

        $dataByCentre = [];
        foreach ($centers as $centre) {
            $roomsData = [];
            foreach ($centre->rooms as $room) {
                $roomSubmissions = $submissionsByRoom[$room->name] ?? [];
                
                $runningSchedules = Schedule::with(['timeSlot', 'subject', 'faculty'])
                    ->where('room_id', $room->id)
                    ->where('day_of_week', $today)
                    ->whereHas('timeSlot', function ($query) use ($currentTime) {
                        $query->where('start_time', '<=', $currentTime)
                              ->where('end_time', '>=', $currentTime);
                    })
                    ->get();

                $roomsData[] = [
                    'room' => $room,
                    'running_schedules' => $runningSchedules,
                    'submissions' => $roomSubmissions,
                ];
            }

            $dataByCentre[$centre->id] = [
                'centre' => $centre,
                'rooms' => $roomsData
            ];
        }

        if ($request->ajax()) {
            $centre = $centers->first();
            if (!$centre) return response('', 404);
            
            return view('public.partials.announcement_column', [
                'centre' => $centre,
                'dataByCentre' => $dataByCentre,
                'now' => $now
            ]);
        }

        return view('public.announcements', compact('centers', 'dataByCentre', 'now'));
    }
}
