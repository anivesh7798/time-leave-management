<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLeaveRequest;
use App\Services\LeaveService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeaveController extends Controller
{
    public function __construct(private readonly LeaveService $service) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->service->listForUser($request->user()->id),
        ]);
    }

    public function store(StoreLeaveRequest $request): JsonResponse
    {
        $leave = $this->service->apply(
            $request->user()->id,
            $request->validated('start_date'),
            $request->validated('end_date'),
        );

        return response()->json(['data' => $leave], 201);
    }
}
