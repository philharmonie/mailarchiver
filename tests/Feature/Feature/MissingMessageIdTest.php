<?php

use App\Models\Email;
use App\Services\EmailParserService;
use Webklex\PHPIMAP\Attribute;
use Webklex\PHPIMAP\Message;

/**
 * A mail whose sender left the Message-ID out, the way webklex reports it.
 */
function imapMessageWithoutId(int $seed): Message
{
    $payload = attachmentPayload(seed: $seed);
    $raw = str_replace("Message-ID: <attached@example.com>\r\n", '', mailWithAttachment($payload));

    return imapMessageFor($raw, $payload, new Attribute('message_id'));
}

test('two different mails without a message id are both archived', function () {
    $parser = app(EmailParserService::class);

    // A null here makes the sync delete the mail from the server as a duplicate.
    expect($parser->parseAndStoreFromImap(imapMessageWithoutId(1)))->not->toBeNull();
    expect($parser->parseAndStoreFromImap(imapMessageWithoutId(2)))->not->toBeNull();

    expect(Email::count())->toBe(2);
    expect(Email::where('message_id', '')->exists())->toBeFalse();
});

test('the same mail without a message id is archived once', function () {
    $parser = app(EmailParserService::class);

    $first = $parser->parseAndStoreFromImap(imapMessageWithoutId(1));

    expect($parser->parseAndStoreFromImap(imapMessageWithoutId(1)))->toBeNull();
    expect(Email::count())->toBe(1);
    expect($first->message_id)->toBe($first->hash.'@mailarchive.local');
    expect($first->verifyHash())->toBeTrue();
});
