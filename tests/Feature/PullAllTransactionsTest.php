<?php

declare(strict_types=1);

use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function fakePayments(int $count, bool $offsetCountsRows): void
{
    $payments = array_map(static fn (int $number): array => ['transactionId' => 'R' . $number, 'amount' => '10.00'], $count > 0 ? range(1, $count) : []);

    Http::swap(new Factory);
    Http::fake([
        '*oauth*' => Http::response(['access_token' => 'token']),
        '*pulltransactions*' => function (Request $request) use ($payments, $offsetCountsRows) {
            $offset = (int) force_string($request['OffSetValue']) * ($offsetCountsRows ? 1 : 10);
            $page = array_slice($payments, $offset, 10);

            return $page === []
                ? Http::response(['RequestID' => 'x', 'ResponseCode' => '1001', 'ResponseMessage' => 'No records found or Organization Name not available'])
                : Http::response(['ResponseCode' => '1000', 'ResponseMessage' => 'Success', 'Response' => [$page]]);
        },
    ]);
}

it('collects every payment of a period once', function (int $count, bool $offsetCountsRows): void {
    fakePayments($count, $offsetCountsRows);

    expect(pull_transactions()->all(now()->subDay(), now())->pluck('transactionId')->sort(SORT_NATURAL)->values()->all())
        ->toBe($count > 0 ? array_map(static fn (int $number): string => 'R' . $number, range(1, $count)) : []);
})->with([0, 1, 10, 11, 20, 34])->with(['offset counts pages' => false, 'offset counts rows' => true]);

it('fails when a page fails, so that a part is not taken for the whole', function (): void {
    Http::swap(new Factory);
    Http::fake([
        '*oauth*' => Http::response(['access_token' => 'token']),
        '*pulltransactions*' => Http::sequence()
            ->push(['ResponseCode' => '1000', 'Response' => [[['transactionId' => 'R1']]]])
            ->push(['ResponseCode' => '500', 'ResponseMessage' => 'Start date time format is wrong'], 500),
    ]);

    pull_transactions()->all(now()->subDay(), now());
})->throws(RuntimeException::class, 'Safaricom did not give the payments');
