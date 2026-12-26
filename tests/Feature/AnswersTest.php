<?php

declare(strict_types=1);

use Illuminate\Support\Arr;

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
        ['hasErrors' => true, 'absoluteSuccess' => false, 'errorDefinition' => query_known('400.003.01')],
    ],
]);

/**
 * @return array<array-key, mixed>
 */
function query_known(string $code): array
{
    return Arr::wrap(Arr::wrap(require dirname(__DIR__, 2) . '/config/directory.php')[$code] ?? null);
}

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

it('reads the balance of each account', function (): void {
    expect(parse_account_balance('Working Account|KES|700000.00|700000.00|0.00|0.00&Charges Paid Account|KES|-1540.00|-1540.00|0.00|0.00&nothing')->all())
        ->toBe(['workingAccount' => '700000.00', 'chargesPaidAccount' => '-1540.00']);
});

it('writes a phone number as Safaricom wants it', function (string $number): void {
    expect(sanitise_phone_number($number))->toBe('254712254678');
})->with(['0712254678', '712254678', '254712254678', '+254712254678', '+2540712254678']);

it('leaves an empty phone number empty', function (): void {
    expect(sanitise_phone_number(''))->toBe('');
});

it('refuses what is not a phone number', fn (string $number): string => sanitise_phone_number($number))
    ->with(['+', '07122', '07122546789', 'abcdefghi', "712254678\n"])
    ->throws(Exception::class, 'Invalid Phone Number Provided.');

it('keeps the small helpers', function (): void {
    expect(tannery(true, 1, 2))->toBe(1)->and(tannery(false, 1, 2))->toBe(2)
        ->and(andCheck(true, false))->toBeFalse()
        ->and(orCheck(true, false))->toBeTrue();
});

it('leaves a function of the application with the same name alone', function (string $file): void {
    require dirname(__DIR__, 2) . "/src/Helpers/{$file}.php";

    expect(force_string(1, 'text'))->toBe('text');
})->with(['core', 'mpesa', 'services']);
