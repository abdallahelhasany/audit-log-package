<?php

declare(strict_types=1);

namespace Abdallah\AuditLog\Actor;

use Abdallah\AuditLog\Contracts\ActorResolver;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Foundation\Application;

/**
 * Order of precedence: explicit actor from the context, the authenticated user,
 * the console command that is running, a guest request.
 */
final class DefaultActorResolver implements ActorResolver
{
    public function __construct(
        private readonly Application $app,
        private readonly ActorContext $context,
        private readonly AuthFactory $auth,
    ) {
    }

    public function resolve(): Actor
    {
        $explicit = $this->context->current();
        if ($explicit !== null) {
            return $explicit;
        }

        [$ip, $agent] = $this->requestDetails();

        $user = $this->auth->guard()->user();
        if ($user !== null) {
            return Actor::fromUser(
                $user,
                $ip,
                $agent,
                (array) config('audit-log.user_name_attributes', ['name', 'email']),
            );
        }

        if (! $this->isHttpRequest()) {
            return Actor::console($this->commandLine());
        }

        return Actor::guest($ip, $agent);
    }

    /** @return array{0: ?string, 1: ?string} */
    private function requestDetails(): array
    {
        if (! $this->isHttpRequest() || ! config('audit-log.capture_request', true)) {
            return [null, null];
        }

        $request = $this->app->make('request');
        $agent = $request->userAgent();

        return [$request->ip(), $agent !== null ? mb_substr($agent, 0, 1000) : null];
    }

    /**
     * Console runs have no matched route. A request handled by the router does,
     * which also holds for HTTP tests that run inside the CLI.
     */
    private function isHttpRequest(): bool
    {
        return ! $this->app->runningInConsole() || $this->app->make('router')->current() !== null;
    }

    private function commandLine(): string
    {
        $argv = $_SERVER['argv'] ?? [];
        $parts = array_slice(is_array($argv) ? $argv : [], 1);
        $line = trim('artisan '.implode(' ', array_map('strval', $parts)));

        return mb_substr($line, 0, 250);
    }
}
