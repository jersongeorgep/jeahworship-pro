<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * A domain rule of the marketplace was violated, e.g. a coupon that cannot be
 * used or a stock level that is too low.
 */
class MarketplaceException extends Exception
{
    protected int $status = 422;

    protected array $context = [];

    public static function make(string $message, array $context = [], int $status = 422): self
    {
        $exception = new self($message, $status);
        $exception->context = $context;
        $exception->status = $status;

        return $exception;
    }

    public function context(): array
    {
        return $this->context;
    }

    public function render(Request $request): ?JsonResponse
    {
        if (! $request->expectsJson() && ! $request->is('api/*') && ! $request->is('admin/*')) {
            return null;
        }

        return response()->json([
            'message' => $this->getMessage(),
            'context' => $this->context,
        ], $this->status);
    }
}
