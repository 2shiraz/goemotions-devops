<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Ml\MlClientInterface;
use App\Ml\MlServiceException;
use App\Repositories\PredictionRepository;
use App\Support\Json;
use App\Support\Validator;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Orchestrates inference: validates input, calls the ML service, stores the result.
 */
final class PredictionController
{
    public function __construct(
        private readonly PredictionRepository $predictions,
        private readonly MlClientInterface $ml,
    ) {
    }

    public function create(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $data = Json::body($request);
        if ($data === null) {
            return Json::write($response, ['error' => 'Expected a JSON object'], 400);
        }
        $errors = Validator::prediction($data);
        if ($errors !== []) {
            return Json::write($response, ['error' => 'Validation failed', 'fields' => $errors], 422);
        }

        /** @var array{text: string} $data */
        try {
            $result = $this->ml->predict($data['text']);
        } catch (MlServiceException) {
            return Json::write($response, ['error' => 'The ML service is unavailable, please try again'], 502);
        }

        $record = $this->predictions->create(
            AuthController::userId($request),
            $data['text'],
            $result['prediction'],
            $result['scores'],
            $result['model'],
        );

        return Json::write($response, [
            'prediction' => $record,
            'disclaimer' => 'Research/teaching prototype only. Scores are LinearSVC decision values, not probabilities.',
        ], 201);
    }

    public function list(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $records = $this->predictions->listForUser(AuthController::userId($request));

        return Json::write($response, ['predictions' => $records, 'count' => count($records)]);
    }

    /**
     * @param array<string, string> $args
     */
    public function show(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $record = $this->predictions->findForUser((int) $args['id'], AuthController::userId($request));
        if ($record === null) {
            return Json::write($response, ['error' => 'Prediction not found'], 404);
        }

        return Json::write($response, ['prediction' => $record]);
    }
}
