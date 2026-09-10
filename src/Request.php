<?php

namespace Infokub\Http;

final class Request
{
    private array $params = [];

    public function __construct(
        private readonly string $method,
        private readonly string $path,
        private readonly array $query = [],
        private readonly array $headers = [],
        private readonly array $post = [],
        private readonly mixed $body = null,
    ) {
    }

    public static function fromGlobals(): static
    {
        $body = file_get_contents('php://input');

        return new static(
            method: $_SERVER['REQUEST_METHOD'] ?? 'GET',
            path: parse_url(
                $_SERVER['REQUEST_URI'] ?? '/',
                PHP_URL_PATH
            ) ?: '/',
            query: $_GET,
            headers: self::getHeaders(),
            post: $_POST,
            body: $body === '' ? null : $body,
        );
    }
	
	public static function fromRoute(
		string $path,
	): static {
		$request = self::fromGlobals();

		return new static(
			method: $request->method(),
			path: $path,
			query: $request->query(),
			headers: $request->headers(),
			post: $request->post(),
			body: $request->body(),
		);
	}

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function query(): array
    {
        return $this->query;
    }

    public function headers(): array
    {
        return $this->headers;
    }

    public function post(): array
    {
        return $this->post;
    }

    public function body(): mixed
    {
        return $this->body;
    }

    public function params(): array
    {
        return $this->params;
    }

    public function setParams(array $params): void
    {
        $this->params = $params;
    }

    private static function getHeaders(): array
    {
        if (function_exists('getallheaders')) {
            return getallheaders();
        }

        $headers = [];

        foreach ($_SERVER as $key => $value) {
            if (!str_starts_with($key, 'HTTP_')) {
                continue;
            }

            $name = str_replace(
                ' ',
                '-',
                ucwords(
                    strtolower(
                        str_replace(
                            '_',
                            ' ',
                            substr($key, 5)
                        )
                    )
                )
            );

            $headers[$name] = $value;
        }

        return $headers;
    }
	
	public function bearer(): ?string
	{
		$authorization = $this->headers['Authorization']
			?? $this->headers['authorization']
			?? null;

		if ($authorization === null) {
			return null;
		}

		if (
			!preg_match(
				'/^Bearer\s+(.+)$/i',
				$authorization,
				$matches,
			)
		) {
			return null;
		}

		return $matches[1];
	}
}