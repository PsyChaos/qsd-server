<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Resources\UserResource;
use QSD\Core\Resource\ResourceRegistry;
use QSD\Server\Server\MemoryDataFetcher;
use QSD\Server\Server\Request;
use QSD\Server\Server\RequestHandler;

// Initialize QSD components
$resourceRegistry = new ResourceRegistry();
$userResource = new UserResource();
$resourceRegistry->register($userResource->toResource());

$dataFetcher = new MemoryDataFetcher();
$requestHandler = new RequestHandler($resourceRegistry, $dataFetcher);

// Handle request
$request = Request::fromGlobals();
$response = $requestHandler->handle($request);
$response->sendToPhp();