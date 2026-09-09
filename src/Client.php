<?php
declare(strict_types=1);

namespace Infokub\Http;

/**
 * Remplace SKUrl.
 *
 * Changement de comportement volontaire : l'ancien SKUrl lisait la
 * constante globale MODE pour décider de désactiver la vérification SSL.
 * Une lib Composer ne doit pas dépendre d'une constante globale définie
 * par l'application qui l'utilise -> $verifySsl est maintenant un
 * paramètre explicite du constructeur.
 */
final class Client
{
    private \CurlHandle $session;
    private array $headers = [];
    private int $errorNo = 0;
    private string $errorMessage = '';
    private int $httpCode = 0;

    public function __construct(string $url, bool $verifySsl = true)
    {
        $this->session = curl_init($url);

        curl_setopt($this->session, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($this->session, CURLOPT_HEADER, false);

        if (!$verifySsl) {
            curl_setopt($this->session, CURLOPT_SSL_VERIFYHOST, 0);
            curl_setopt($this->session, CURLOPT_SSL_VERIFYPEER, 0);
        }
    }

    public function method(string $method): static
    {
        curl_setopt($this->session, CURLOPT_CUSTOMREQUEST, $method);
        return $this;
    }

    public function post(array|string $data): static
    {
        if (is_array($data)) {
            $data = http_build_query($data, '', '&');
        }

        curl_setopt($this->session, CURLOPT_POST, true);
        curl_setopt($this->session, CURLOPT_POSTFIELDS, $data);
        return $this;
    }

    public function body(string $data): static
    {
        curl_setopt($this->session, CURLOPT_POSTFIELDS, $data);
        return $this;
    }

    public function setHeader(string $name, string $value): static
    {
        $this->headers[] = "{$name}: {$value}";
        return $this;
    }

    public function bearerToken(string $token): static
    {
        return $this->setHeader('Authorization', 'Bearer ' . $token);
    }

    public function url(string $url): static
    {
        curl_setopt($this->session, CURLOPT_URL, $url);
        return $this;
    }

    public function send(bool $debug = false): string|false
    {
        curl_setopt($this->session, CURLOPT_HTTPHEADER, $this->headers);

        if ($debug) {
            curl_setopt($this->session, CURLINFO_HEADER_OUT, true);
        }

        $res = curl_exec($this->session);
        $this->httpCode = (int) curl_getinfo($this->session, CURLINFO_HTTP_CODE);

        if ($res === false) {
            $this->errorNo = curl_errno($this->session);
            $this->errorMessage = curl_error($this->session);
        }

        if ($debug) {
            var_dump(curl_getinfo($this->session));
        }

        curl_close($this->session);

        return $res;
    }

    public function error(): ?string
    {
        return $this->errorNo !== 0 ? "Error {$this->errorNo}: {$this->errorMessage}" : null;
    }

    public function httpCode(): int
    {
        return $this->httpCode;
    }
}
