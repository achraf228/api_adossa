<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewReportRequest;
use App\Http\Resources\ReportResource;
use App\Models\Discussion;
use App\Models\Report;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('moderate', Discussion::class);

        $items = Report::with(['reporter:id,name', 'reportable'])
            ->where('status', $request->query('status', ReportStatus::Open->value))->latest()->paginate($this->perPage($request));

        return $this->paginated($items, ReportResource::class);
    }

    public function review(ReviewReportRequest $request, Report $report): JsonResponse
    {
        $this->authorize('moderate', Discussion::class);
        $report->update(['status' => $request->validated('status'), 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);

        return $this->ok(new ReportResource($report->load(['reporter:id,name', 'reportable'])), 'Signalement traité.');
    }
}
