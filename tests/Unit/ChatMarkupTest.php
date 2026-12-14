<?php

use App\Support\ChatMarkup;

test('a plain message stays one text part', function () {
    expect(ChatMarkup::parts('سلام دنیا'))->toBe([['type' => 'text', 'text' => 'سلام دنیا']]);
});

test('a fenced block becomes a code part', function () {
    $parts = ChatMarkup::parts("این را ببین:\n```php\necho 1;\n```");

    expect($parts)->toHaveCount(2);
    expect($parts[0]['type'])->toBe('text');
    expect($parts[1])->toBe(['type' => 'code', 'text' => 'echo 1;']);
});

test('a block without a closing fence runs to the end', function () {
    $parts = ChatMarkup::parts("```\nline one\nline two");

    expect($parts)->toHaveCount(1);
    expect($parts[0]['type'])->toBe('code');
    expect($parts[0]['text'])->toBe("line one\nline two");
});
