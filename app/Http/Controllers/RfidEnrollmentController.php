<?php

namespace App\Http\Controllers;

use App\Services\RfidEnrollmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class RfidEnrollmentController extends Controller
{
    public function store(Request $request, RfidEnrollmentService $enrollments): JsonResponse
    {
        $id = $enrollments->start($this->owner($request));
        if ($id === null) {
            return response()->json(['message' => 'Another card scan is in progress. Try again shortly.'], 409);
        }

        $routePrefix = strtolower($request->user()->role);

        return response()->json(['url' => route($routePrefix.'.rfid-enrollments.show', $id)], 201)
            ->header('Cache-Control', 'no-store');
    }

    public function show(Request $request, string $enrollment, RfidEnrollmentService $enrollments): JsonResponse
    {
        $result = $enrollments->result($enrollment, $this->owner($request));
        abort_if($result === null, 404);

        return response()->json($result)->header('Cache-Control', 'no-store');
    }

    public function destroy(Request $request, string $enrollment, RfidEnrollmentService $enrollments): Response
    {
        $enrollments->cancel($enrollment, $this->owner($request));

        return response()->noContent();
    }

    private function owner(Request $request): string
    {
        return (string) $request->user()->getAuthIdentifier();
    }
}
