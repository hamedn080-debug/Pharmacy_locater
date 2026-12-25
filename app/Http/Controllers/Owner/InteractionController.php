<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\CustomerInteraction;
use App\Models\Pharmacy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class InteractionController extends Controller
{
    public function index(Pharmacy $pharmacy): JsonResponse
    {
        Gate::authorize('manage', $pharmacy);

        return response()->json(['interactions' => DB::table('customer_interactions AS i')
            ->join('users AS u', 'u.id', '=', 'i.customer_id')->where('i.pharmacy_id', $pharmacy->id)
            ->orderByRaw("CASE WHEN i.status = 'open' THEN 0 ELSE 1 END")->orderByDesc('i.id')->limit(100)
            ->get(['i.id', 'i.type', 'i.channel', 'i.subject', 'i.notes', 'i.status', 'i.follow_up_at', 'i.created_at', 'u.name AS customer', 'u.phone'])]);
    }

    public function update(Request $request, CustomerInteraction $interaction): JsonResponse
    {
        Gate::authorize('manage', Pharmacy::findOrFail($interaction->pharmacy_id));
        $data = $request->validate([
            'status' => ['required', 'in:open,closed'],
            'follow_up_at' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $interaction->update($data + ['handled_by' => $request->user()->id]);

        return response()->json(['ok' => true]);
    }
}
