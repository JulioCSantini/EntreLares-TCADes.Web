<?php

namespace App\Http\Controllers;

use App\Models\Report;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $targetTable = match ($request->input('type')) {
            'PRODUTO' => 'products',
            'CONTA' => 'users',
            default => 'pets',
        };

        $validated = $request->validate([
            'type' => ['required', 'in:PET,PRODUTO,CONTA'],
            'target_id' => ['required', 'integer', 'min:1', Rule::exists($targetTable, 'id')],
            'content' => ['required', 'string'],
            'error_description' => ['nullable', 'string'],
        ]);

        $report = Report::query()->create([
            'inspector_id' => $request->user()->id,
            'status' => 'ABERTA',
            ...$validated,
        ]);

        return response()->json(['report' => $report], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $reports = Report::query()->with('inspector')->latest()->get();
        return response()->json(['reports' => $reports]);
    }

    public function mine(Request $request): JsonResponse
    {
        $reports = Report::query()
            ->where('inspector_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json(['reports' => $reports]);
    }

    public function resolve(Request $request, Report $report): JsonResponse
    {
        $report->update(['status' => 'RESOLVIDA']);
        return response()->json(['report' => $report->fresh('inspector')]);
    }
}
