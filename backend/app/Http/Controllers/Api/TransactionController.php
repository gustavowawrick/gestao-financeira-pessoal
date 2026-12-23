<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TransactionIndexRequest;
use App\Http\Requests\TransactionRequest;
use App\Http\Resources\TransactionResource;
use App\Models\Transaction;
use App\Services\FinancialWrite;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

class TransactionController extends Controller
{
    public function index(TransactionIndexRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();
        $start = Carbon::createFromFormat('!Y-m', $filters['month'] ?? now()->format('Y-m'));
        $query = $request->user()->transactions()
            ->with('category:id,name,color')
            ->whereBetween('occurred_on', [$start->toDateString(), $start->endOfMonth()->toDateString()]);

        foreach (['type', 'category_id'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        if (isset($filters['q'])) {
            $text = strtr($filters['q'], ['!' => '!!', '%' => '!%', '_' => '!_']);
            $query->whereRaw("description LIKE ? ESCAPE '!'", ['%'.$text.'%']);
        }

        $transactions = $query->orderByDesc('occurred_on')->orderByDesc('id')
            ->paginate(20)->appends($filters);

        return TransactionResource::collection($transactions);
    }

    public function store(TransactionRequest $request): TransactionResource
    {
        $transaction = FinancialWrite::run(
            fn () => $request->user()->transactions()->create($request->validated()),
            'category_id',
        );

        return new TransactionResource($transaction->load('category'));
    }

    public function show(Transaction $transaction): TransactionResource
    {
        return new TransactionResource($transaction->load('category'));
    }

    public function update(TransactionRequest $request, Transaction $transaction): TransactionResource
    {
        FinancialWrite::run(fn () => $transaction->update($request->validated()), 'category_id');

        return new TransactionResource($transaction->load('category'));
    }

    public function destroy(Transaction $transaction): Response
    {
        $transaction->delete();

        return response()->noContent();
    }
}
