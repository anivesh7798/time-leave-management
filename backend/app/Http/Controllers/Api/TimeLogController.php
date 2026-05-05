<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexTimeLogRequest;
use App\Http\Requests\StoreTimeLogRequest;
use App\Services\TimeLogService;
use Illuminate\Http\JsonResponse;

class TimeLogController extends Controller
{
    public function __construct(private readonly TimeLogService $service) {}

    public function index(IndexTimeLogRequest $request): JsonResponse
    {
        $logs = $this->service->listForDate(
            $request->user()->id,
            $request->validated('date'),
        );

        return response()->json(['data' => $logs]);
    }

    public function store(StoreTimeLogRequest $request): JsonResponse
    {
        $this->service->logTasks(
            $request->user()->id,
            $request->validated('work_date'),
            $request->validated('tasks'),
        );

        return response()->json(['message' => 'Time logged.'], 201);
    }
}
