<?php

namespace Infokub\Http;

use Throwable;

final class Response
{
    /**
     * @var callable(Throwable): Response|null
     */
    private static $errorHandler = null;

    public function __construct(
        private readonly mixed $body = null,
        private readonly int $status = 200,
        private readonly array $headers = [],
    ) {
    }

    public static function setErrorHandler(
        callable $handler
    ): void {
        self::$errorHandler = $handler;
    }

    public static function error(
        Throwable $exception
    ): static {
        if (self::$errorHandler !== null) {
            $response = (self::$errorHandler)($exception);

            if ($response instanceof static) {
                return $response;
            }
        }

        return new static(
            body: body: $exception->getMessage(),
            status: 500,
        );
    }

    public function body(): mixed
    {
        return $this->body;
    }

    public function status(): int
    {
        return $this->status;
    }

    public function headers(): array
    {
        return $this->headers;
    }

    public function send(): void
    {
        http_response_code($this->status);

        foreach ($this->headers as $name => $value) {
            header(sprintf('%s: %s', $name, $value));
        }

        if ($this->body !== null) {
            echo $this->body;
        }
    }

	public static function asJson(
		array $data,
		int $code = 200
	): static {
		return new static(
			body: json_encode(
				$data,
				JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
			),
			status: $code,
			headers: [
				'Content-Type' => 'application/json; charset=utf-8',
			],
		);
	}
}