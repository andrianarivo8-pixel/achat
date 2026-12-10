<?php

namespace App\Libraries;

use App\Exceptions\DroitRefuse;
use App\Exceptions\DoublonDetecte;
use App\Exceptions\StockInsuffisant;
use App\Exceptions\TransitionInterdite;
use CodeIgniter\Debug\ExceptionHandler;
use CodeIgniter\Debug\ExceptionHandlerInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Exceptions as ExceptionsConfig;
use Throwable;

/**
 * Traduit les exceptions métier en statuts HTTP explicites,
 * puis délègue le rendu au handler natif de CodeIgniter.
 */
final class BusinessExceptionHandler implements ExceptionHandlerInterface
{
    /**
     * @var array<class-string<Throwable>, int>
     */
    private const STATUTS = [
        DroitRefuse::class        => 403,
        TransitionInterdite::class => 409,
        DoublonDetecte::class     => 409,
        StockInsuffisant::class   => 422,
    ];

    public function __construct(private readonly ExceptionsConfig $config)
    {
    }

    public static function prendEnCharge(Throwable $exception): bool
    {
        return isset(self::STATUTS[$exception::class]);
    }

    public function handle(
        Throwable $exception,
        RequestInterface $request,
        ResponseInterface $response,
        int $statusCode,
        int $exitCode,
    ): void {
        $statusCode = self::STATUTS[$exception::class] ?? $statusCode;

        (new ExceptionHandler($this->config))->handle(
            $exception,
            $request,
            $response,
            $statusCode,
            $exitCode,
        );
    }
}
