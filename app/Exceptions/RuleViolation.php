<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/** A business rule said no. The key names the message in lang/ar/rules.php. */
class RuleViolation extends RuntimeException
{
    /** @param array<string, int|string> $values */
    public function __construct(public readonly string $rule, public readonly array $values = [])
    {
        parent::__construct($rule);
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'rule' => $this->rule,
            'message' => __('rules.'.$this->rule, $this->values),
        ], 422);
    }
}
