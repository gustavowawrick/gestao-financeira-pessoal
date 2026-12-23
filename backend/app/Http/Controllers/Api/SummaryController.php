<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SummaryResource;
use App\Services\SummaryService;
use Illuminate\Http\Request;

class SummaryController extends Controller
{
    public function __invoke(Request $request, SummaryService $summary): SummaryResource
    {
        $filters = $request->validate(
            ['month' => ['nullable', 'date_format:Y-m']],
            ['month.date_format' => 'Informe o mês no formato AAAA-MM.']
        );

        return new SummaryResource($summary->forUser($request->user(), $filters['month'] ?? null));
    }
}
