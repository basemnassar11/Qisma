<?php

namespace App\Ledger;

use RuntimeException;

/** A split the Ledger rejects: the form field to blame, and the translation key (with its replacements) saying why. */
final class SplitException extends RuntimeException
{
    /**
     * @param  array<string, string>  $replace
     */
    public function __construct(public readonly string $field, public readonly string $key, public readonly array $replace = [])
    {
        parent::__construct($key);
    }
}
