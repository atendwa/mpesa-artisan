<?php

declare(strict_types=1);

it('reads whether a request was accepted, and whether it was paid', function (array $answer, array $expected): void {
    $parsed = parse_response(collect($answer));

    expect($parsed->all())->toMatchArray($expected)
        ->and(parse_response($parsed)->all())->toMatchArray($expected);
})->with([
    'accepted' => [['ResponseCode' => '0'], ['responseCode' => '0', 'successfulResponse' => true, 'absoluteSuccess' => false]],
    'accepted, with many zeros' => [['ResponseCode' => '00000000'], ['responseCode' => '0', 'successfulResponse' => true]],
    'accepted, as a number' => [['ResponseCode' => 0], ['responseCode' => '0', 'successfulResponse' => true]],
    'paid' => [['ResponseCode' => '0', 'ResultCode' => '0'], ['successfulResult' => true, 'absoluteSuccess' => true]],
    'cancelled' => [['ResponseCode' => '0', 'ResultCode' => '1032'], ['resultCode' => '1032', 'successfulResult' => false, 'absoluteSuccess' => false]],
    'refused' => [
        ['errorCode' => '400.003.01', 'errorMessage' => 'Invalid Access Token'],
        ['hasErrors' => true, 'absoluteSuccess' => false, 'errorDefinition' => [
            'cause' => 'Your request body is not properly drafted.',
            'solution' => 'Regenerate a new token and use it before expiry, if you are copy-pasting manually make sure you’ve pasted the correct access token.',
        ]],
    ],
]);

it('leaves out a message for the customer that says the same again', function (): void {
    expect(parse_response(collect(['ResponseDescription' => 'Done', 'CustomerMessage' => 'Done']))->has('customerMessage'))->toBeFalse()
        ->and(parse_response(collect(['ResponseDescription' => 'Done', 'CustomerMessage' => 'Pay']))->get('customerMessage'))->toBe('Pay');
});

it('explains every code of the directory, and says so for one it does not know', function (): void {
    foreach (array_keys((array) config('directory')) as $code) {
        expect(query_directory((string) $code)['cause'])->not->toBe('no record found');
    }

    expect(query_directory('nothing')['cause'])->toBe('no record found');
});

it('reads the balance of each account', function (string $result, array $balances): void {
    expect(parse_account_balance($result)->all())->toBe($balances);
})->with([
    'one account' => ['Working Account|KES|700000.00|700000.00|0.00|0.00', ['workingAccount' => '700000.00']],
    'several, one of them unreadable' => ['Working Account|KES|5.00&nothing&Utility Account|KES|7.00', ['workingAccount' => '5.00', 'utilityAccount' => '7.00']],
    'highest amount last' => ['Working Account|KES|100.00|0.00|20.00|900.00', ['workingAccount' => '900.00']],
    'by size, not by spelling' => ['Working Account|KES|9.00|1000.00|0.00|0.00', ['workingAccount' => '1000.00']],
    'below zero' => ['Charges Paid Account|KES|-1540.00|-20.00|0.00|0.00', ['chargesPaidAccount' => '-1540.00']],
    'nothing in it' => ['Working Account|KES|0.00|0.00|0.00|0.00', ['workingAccount' => '0.00']],
    'less than a shilling' => ['Working Account|KES|0.50|-3.00', ['workingAccount' => '0.50']],
    'no currency' => ['Working Account|250.00', ['workingAccount' => '250.00']],
]);

it('writes a phone number as Safaricom wants it', function (string $number): void {
    expect(sanitise_phone_number($number))->toBe('254712254678');
})->with(['0712254678', '712254678', '254712254678', '+254712254678', '+2540712254678']);

it('leaves an empty phone number empty', function (): void {
    expect(sanitise_phone_number(''))->toBe('');
});

it('refuses what is not a phone number', fn (string $number): string => sanitise_phone_number($number))
    ->with(['+', '07122', '07122546789', 'abcdefghi', "712254678\n"])
    ->throws(Exception::class, 'Invalid Phone Number Provided.');

it('keeps the small helpers', function (bool $first, bool $second, bool $both, bool $either, string $choice): void {
    expect(andCheck($first, $second))->toBe($both)
        ->and(orCheck($first, $second))->toBe($either)
        ->and(tannery($first, 'yes', 'no'))->toBe($choice);
})->with([
    'neither' => [false, false, false, false, 'no'],
    'only the first' => [true, false, false, true, 'yes'],
    'only the second' => [false, true, false, true, 'no'],
    'both' => [true, true, true, true, 'yes'],
]);

it('leaves a function of the application with the same name alone', function (string $file): void {
    require dirname(__DIR__, 2) . "/src/Helpers/{$file}.php";

    expect(force_string(1, 'text'))->toBe('text');
})->with(['core', 'mpesa', 'services']);
