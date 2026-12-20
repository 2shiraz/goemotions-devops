<?php

declare(strict_types=1);

namespace App;

use App\Controllers\AuthController;
use App\Controllers\CatalogController;
use App\Controllers\HealthController;
use App\Controllers\PredictionController;
use App\Middleware\AuthMiddleware;
use App\Middleware\CorsMiddleware;
use App\Ml\MlClientInterface;
use App\Repositories\PredictionRepository;
use App\Repositories\TokenRepository;
use App\Repositories\UserRepository;
use PDO;
use Slim\App;
use Slim\Factory\AppFactory;
use Slim\Handlers\ErrorHandler;
use Slim\Routing\RouteCollectorProxy;

/**
 * Wires middleware, controllers and routes. Used by public/index.php and by the tests.
 */
final class AppBuilder
{
    /**
     * @return App<\Psr\Container\ContainerInterface|null>
     */
    public static function create(Config $config, PDO $pdo, MlClientInterface $ml): App
    {
        $app = AppFactory::create();
        $responses = $app->getResponseFactory();

        $tokens = new TokenRepository($pdo, $config->tokenTtlSeconds);
        $health = new HealthController($pdo, $ml, $config->appVersion);
        $auth = new AuthController(new UserRepository($pdo), $tokens);
        $predictions = new PredictionController(new PredictionRepository($pdo), $ml);
        $catalog = new CatalogController();
        $requireAuth = new AuthMiddleware($tokens, $responses);

        $app->addBodyParsingMiddleware();
        $app->addRoutingMiddleware();
        $errors = $app->addErrorMiddleware($config->debug, true, $config->debug);
        $errorHandler = $errors->getDefaultErrorHandler();
        if ($errorHandler instanceof ErrorHandler) {
            $errorHandler->forceContentType('application/json');
        }
        // Added last, so it runs first: preflight requests and error responses get CORS headers too.
        $app->add(new CorsMiddleware($config->corsOrigins, $responses));

        $app->group('/api', function (RouteCollectorProxy $api) use ($health, $auth, $predictions, $catalog, $requireAuth): void {
            $api->get('/health', $health);

            $api->post('/auth/register', [$auth, 'register']);
            $api->post('/auth/login', [$auth, 'login']);

            $api->get('/catalog/classes', [$catalog, 'list']);
            $api->get('/catalog/classes/{name}', [$catalog, 'show']);

            $api->group('', function (RouteCollectorProxy $private) use ($auth, $predictions): void {
                $private->post('/auth/logout', [$auth, 'logout']);
                $private->get('/auth/me', [$auth, 'me']);
                $private->get('/predictions', [$predictions, 'list']);
                $private->post('/predictions', [$predictions, 'create']);
                $private->get('/predictions/{id:[0-9]+}', [$predictions, 'show']);
            })->add($requireAuth);
        });

        return $app;
    }
}
