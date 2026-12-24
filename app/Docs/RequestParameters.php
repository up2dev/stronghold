<?php

namespace App\Docs;

use Dedoc\Scramble\Support\Generator\TypeTransformer;
use Dedoc\Scramble\Support\OperationExtensions\ParameterExtractor\ParameterExtractor;
use Dedoc\Scramble\Support\OperationExtensions\RulesExtractor\GeneratesParametersFromRules;
use Dedoc\Scramble\Support\OperationExtensions\RulesExtractor\ParametersExtractionResult;
use Dedoc\Scramble\Support\RouteInfo;
use Illuminate\Support\Str;

/**
 * Tells Scramble what Rivet accepts: the rules of the 'dataValidation' middleware,
 * and the parameters that the package reads without a validator.
 */
class RequestParameters implements ParameterExtractor
{
    use GeneratesParametersFromRules;

    private const array LIST = [
        'page' => 'integer|min:1',
        'limit' => 'integer|min:0',
        'filters' => 'string',
        'sort' => 'string',
        'with' => 'string',
    ];

    private const array LIST_HELP = [
        'limit' => 'Items per page, `0` for all.',
        'filters' => 'For example `email:lk(doe)|n|is_active:ist()`.',
        'sort' => 'For example `email.asc,id.desc`.',
        'with' => 'Relations to load, for example `roles.permissions`.',
    ];

    // The pending token is only needed during a login.
    private const array TWO_FACTOR = [
        'api/auth/2fa/totp/setup' => ['pending_token' => 'string'],
        'api/auth/2fa/totp/confirm' => ['pending_token' => 'string', 'code' => 'required|string'],
        'api/auth/2fa/email/enable' => ['pending_token' => 'string'],
        'api/auth/2fa/email/confirm' => ['pending_token' => 'string', 'code' => 'required|string'],
        'api/auth/2fa/email/request-code' => ['pending_token' => 'string'],
        'api/auth/2fa/verify' => [
            'pending_token' => 'required|string',
            'method' => 'required|in:totp,email,recovery',
            'code' => 'required|string',
        ],
        'api/auth/2fa/recovery-codes' => ['password' => 'required|string'],
    ];

    public function __construct(private TypeTransformer $transformer) {}

    public function handle(RouteInfo $routeInfo, array $parameterExtractionResults): array
    {
        $has_body = in_array(strtoupper($routeInfo->method), ['POST', 'PUT', 'PATCH'], true);
        $rules = match (true) {
            $has_body => self::TWO_FACTOR[$routeInfo->route->uri()] ?? $this->validatorRules($routeInfo),
            $routeInfo->route->getActionMethod() === 'list' => self::LIST,
            default => [],
        };

        if ($rules === []) {
            return $parameterExtractionResults;
        }

        $parameters = $this->makeParameters($rules, $this->transformer, in: $has_body ? 'body' : 'query');

        if (! $has_body) {
            foreach ($parameters as $parameter) {
                $parameter->description(self::LIST_HELP[$parameter->name] ?? '');
            }
        }

        // Replaces what Scramble guessed from the code.
        return [
            ...array_filter($parameterExtractionResults, fn ($result) => $result->parameters !== []),
            new ParametersExtractionResult($parameters),
        ];
    }

    private function validatorRules(RouteInfo $routeInfo): array
    {
        $middleware = collect($routeInfo->route->gatherMiddleware())
            ->diff($routeInfo->route->excludedMiddleware())
            ->first(fn (string $name) => str_starts_with($name, 'dataValidation:'));

        if (is_null($middleware)) {
            return [];
        }

        [$validator, $namespace] = explode(',', Str::after($middleware, ':')) + [1 => 'app'];
        $class = ltrim(nsval($namespace).'\\Data\\Validators'.nsval($validator).'Validator', '\\');

        // The rules of a validator depend on the method of the current request.
        $method = request()->method();
        request()->setMethod(strtoupper($routeInfo->method));

        try {
            return new $class([])->getRules();
        } finally {
            request()->setMethod($method);
        }
    }
}
