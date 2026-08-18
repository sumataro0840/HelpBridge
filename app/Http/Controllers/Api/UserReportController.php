<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserReportRequest;
use App\Models\User;
use App\Models\UserReport;
use Illuminate\Http\JsonResponse;

class UserReportController extends Controller
{
    public function store(StoreUserReportRequest $request, User $user): JsonResponse
    {
        $this->authorize('create', [UserReport::class, $user]);

        $report = UserReport::query()->create([
            ...$request->validated(),
            'reporter_id' => $request->user()->id,
            'reported_user_id' => $user->id,
            'status' => 'pending',
        ]);

        return response()->json([
            'data' => ['id' => $report->id, 'status' => $report->status],
            'message' => __('ui.report_received'),
        ], 201);
    }
}
