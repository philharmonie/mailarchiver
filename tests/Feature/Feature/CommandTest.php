<?php

use App\Models\Email;
use App\Models\ImapAccount;
use App\Services\ImapService;

test('archive emails command validates account exists', function () {
    $this->artisan('emails:archive', ['--account' => 999])
        ->expectsOutput('Account with ID 999 not found.')
        ->assertFailed();
});

test('archive emails command skips inactive accounts', function () {
    $account = ImapAccount::factory()->create([
        'is_active' => false,
        'name' => 'Inactive Test Account',
    ]);

    $this->artisan('emails:archive', ['--account' => $account->id])
        ->assertSuccessful();
});

test('one archived mail is a success, not a failure', function () {
    $account = ImapAccount::factory()->create(['is_active' => true]);

    $this->mock(ImapService::class, function ($mock) {
        $mock->shouldReceive('connectToAccount');
        $mock->shouldReceive('fetchAndArchiveEmails')->andReturnUsing(function (?int $limit, callable $progress): array {
            $email = new Email(['subject' => 'The only one']);
            $progress(1, 1, $email);

            return [$email];
        });
    });

    $this->artisan('emails:archive', ['--account' => $account->id])->assertSuccessful();
    $this->artisan('emails:archive')
        ->expectsOutput('Total emails archived: 1')
        ->doesntExpectOutputToContain('due to errors')
        ->assertSuccessful();
});

test('an account that cannot be reached still fails', function () {
    $account = ImapAccount::factory()->create(['is_active' => true]);

    $this->mock(ImapService::class, function ($mock) {
        $mock->shouldReceive('connectToAccount')->andThrow(new Exception('no connection'));
    });

    $this->artisan('emails:archive', ['--account' => $account->id])->assertFailed();
});

test('imap sync command can run without errors', function () {
    $this->artisan('imap:sync')
        ->assertSuccessful();
});
