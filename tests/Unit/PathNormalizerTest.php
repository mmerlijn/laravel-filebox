<?php

use Mmerlijn\Filebox\Support\PathNormalizer;

it('normalizes harmless path segments and blocks traversal and absolute paths', function () {
    expect(PathNormalizer::relative('invoices//2026/./march'))->toBe('invoices/2026/march');
    expect(fn () => PathNormalizer::relative('../outside'))->toThrow(InvalidArgumentException::class);
    expect(fn () => PathNormalizer::relative('invoices/../../outside'))->toThrow(InvalidArgumentException::class);
    expect(fn () => PathNormalizer::relative("/outside"))->toThrow(InvalidArgumentException::class);
    expect(fn () => PathNormalizer::relative("invoices\0/outside"))->toThrow(InvalidArgumentException::class);
});

it('keeps uploaded names readable while removing unsafe characters', function () {
    expect(PathNormalizer::filename('../../Quarterly: report?.pdf'))->toBe('Quarterly- report-.pdf');
});
