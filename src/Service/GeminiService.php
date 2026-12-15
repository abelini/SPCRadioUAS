<?php

declare(strict_types=1);

namespace SPC\Service;

use Gemini;
use Gemini\Client;
use Cake\Core\Configure;
use Cake\Log\Log;
use Exception;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\HttpClient\Psr18Client;
use Time\Duration;

class GeminiService
{
    private const int TOTAL_BUDGET_SECONDS = 90;

    private const int ATTEMPT_TIMEOUT = 45;

    private const int ATTEMPT_MAX_DURATION = 60;

    private const int MIN_ATTEMPT_SECONDS = 5;

    protected Client $engine;

    protected string $APIKey;

    protected Duration $budget;

    private int $budgetSeconds = self::TOTAL_BUDGET_SECONDS;

    protected array $models = [
        'gemini-3.5-flash-lite',
        'gemini-2.5-flash-lite',
        'gemini-3.5-flash',
        'gemini-3.6-flash',
        'gemini-3.7-flash',
        'gemini-3.8-flash',
    ];

    public function __construct()
    {
        $this->APIKey = Configure::read('SensitiveData.Gemini.APIKey');
        $this->budgetSeconds = self::effectiveBudgetSeconds();
        $this->budget = Duration::fromSeconds($this->budgetSeconds);
        $this->engine = $this->createEngine(self::ATTEMPT_TIMEOUT, self::ATTEMPT_MAX_DURATION);
    }

    /**
     * Genera texto con Gemini respetando un presupuesto total de espera.
     *
     * Si el presupuesto se agota sin respuesta, devuelve el prompt original
     * para que el usuario pueda copiarlo y usarlo en un chatbot.
     *
     * @param string $prompt Instrucción para el modelo.
     * @param string $model Modelo inicial.
     * @return string Texto generado o fallback con el prompt.
     */
    public function generateText(string $prompt, string $model = 'gemini-3.1-flash-lite'): string
    {
        $start = hrtime(true);
        set_time_limit($this->budgetSeconds + 15);
        $lastCausa = 'timeout';
        $models = array_values(array_unique(array_merge([$model], $this->models)));
        $total = count($models);

        foreach ($models as $index => $currentModel) {
            $maxRetries = 2;
            $retryCount = 0;
            $wait = Duration::fromSeconds(2);
            $causa = '';

            while ($retryCount < $maxRetries) {
                $remaining = $this->remainingBudget($start);

                if ($remaining->negative || $remaining < Duration::fromSeconds(self::MIN_ATTEMPT_SECONDS)) {
                    return $this->promptFallback($prompt, 'timeout');
                }

                $this->engine = $this->createEngine(
                    min(self::ATTEMPT_TIMEOUT, $remaining->seconds),
                    min(self::ATTEMPT_MAX_DURATION, $remaining->seconds),
                );

                try {
                    $result = $this->engine->generativeModel(model: $currentModel)->generateContent($prompt);

                    return
                        $result->text() .
                        '<br><br><br>' .
                        '<p class="generated-footnote">Generado con el modelo: ' . $currentModel . '</p>';
                } catch (Exception $e) {
                    $causa = $this->classifyError($e->getMessage());
                    $lastCausa = $causa;

                    if ($causa === 'error') {
                        Log::error("Error en Gemini ($currentModel): " . $e->getMessage());
                        break;
                    }

                    $retryCount++;
                    if ($retryCount < $maxRetries) {
                        sleep($wait->seconds);
                        $wait = $wait->multiplyBy(2);
                        continue;
                    }
                }
            }

            if ($index + 1 < $total) {
                $siguiente = $models[$index + 1];
                Log::warning("Gemini ($currentModel) falló por $causa. Cambiando de modelo a $siguiente.");
            }
        }

        return $this->promptFallback($prompt, $lastCausa);
    }

    /**
     * Calcula el presupuesto restante desde el inicio de la generación.
     *
     * @param int $start Marca de tiempo inicial en nanosegundos (hrtime).
     * @return Duration Tiempo restante; negativo si ya se agotó.
     */
    private function remainingBudget(int $start): Duration
    {
        return $this->budget->sub(Duration::fromNanoseconds(hrtime(true) - $start));
    }

    /**
     * Construye el cliente HTTP de Gemini con timeouts acotados al presupuesto.
     *
     * @param int $timeout Timeout de inactividad en segundos.
     * @param int $maxDuration Tope total por request en segundos.
     * @return Client Cliente listo para generar contenido.
     */
    private function createEngine(int $timeout, int $maxDuration): Client
    {
        return Gemini::factory()
            ->withApiKey($this->APIKey)
            ->withHttpClient(new Psr18Client(HttpClient::create([
                'timeout' => $timeout,
                'max_duration' => $maxDuration,
            ])))
            ->make();
    }

    /**
     * Devuelve el prompt con un aviso destacado y un botón para copiarlo.
     *
     * @param string $prompt Prompt original.
     * @param string $causa Causa del fallo: 'cuota', 'timeout' o 'error'.
     * @return string HTML del fallback.
     */
    public function promptFallback(string $prompt, string $causa = 'error'): string
    {
        return self::buildPromptFallback($prompt, $causa);
    }

    /**
     * Presupuesto efectivo: el total deseado acotado por el límite de PHP.
     */
    private static function effectiveBudgetSeconds(): int
    {
        $limit = (int)ini_get('max_execution_time');

        if ($limit === 0) {
            return self::TOTAL_BUDGET_SECONDS;
        }

        return min(self::TOTAL_BUDGET_SECONDS, max(5, $limit - 5));
    }

    /**
     * Arma el HTML del fallback sin necesidad de instanciar el servicio.
     */
    public static function buildPromptFallback(string $prompt, string $causa = 'error'): string
    {
        $escaped = htmlspecialchars($prompt, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $budgetSeconds = self::effectiveBudgetSeconds();

        $titulo = match ($causa) {
            'cuota' => 'Se agotó la cuota de Gemini.',
            'timeout' => 'Gemini no respondió a tiempo.',
            default => 'Gemini no pudo generar el contenido.',
        };

        $modelos = [
            ['ChatGPT', 'https://chatgpt.com', 'fa-brands fa-openai'],
            ['Gemini', 'https://gemini.google.com/app', 'fa-brands fa-google'],
            ['Claude', 'https://claude.ai', 'fa-brands fa-claude'],
            ['Grok', 'https://grok.com', 'fa-brands fa-x-twitter'],
            ['DeepSeek', 'https://chat.deepseek.com', 'fa-brands fa-docker'],
            ['Copilot', 'https://copilot.cloud.microsoft/es-mx/', 'fa-brands fa-microsoft'],
            ['Perplexity', 'https://www.perplexity.ai/', 'fa-solid fa-star-of-life'],
            ['Deep AI', 'https://deepai.org/chat', 'fa-brands fa-rocketchat']
        ];
        $links = '';
        foreach ($modelos as [$nombre, $url, $icono]) {
            $links .= '<a class="w3-button w3-round w3-white w3-border w3-margin-right w3-margin-bottom" href="' . $url . '" target="_blank" rel="noopener" title="Abrir ' . $nombre . ' en una pestaña nueva"><i class="' . $icono . '"></i> ' . $nombre . '</a>';
        }

        return
            '<div class="message error w3-margin-top">' .
            '<i class="fa-solid fa-triangle-exclamation"></i> ' . $titulo . '<br>' .
            'Se alcanzó el límite de espera de ' . $budgetSeconds . ' segundos sin una respuesta válida.' .
            '</div>' .
            '<p>' .
            '<button type="button" id="copy-prompt-btn" class="w3-button w3-round w3-blue" style="padding:4px 8px;">' .
            '<i class="fa-regular fa-copy"></i>' .
            '</button>' . ' Copia y pega este prompt en tu agente de IA favorito para generar manualmente la publicación:</p>' .
            '<textarea id="prompt-fallback-text" readonly class="w3-input w3-border" rows="14" ' .
            'style="font-family:monospace;font-size:13px;">' . $escaped . '</textarea>' .

            '<div class="w3-margin-top">' . $links . '</div>';
    }

    /**
     * Clasifica la causa del error de la API de Gemini.
     *
     * @param string $message Mensaje de la excepción.
     * @return string Causa: 'cuota', 'timeout' o 'error'.
     */
    private function classifyError(string $message): string
    {
        if (str_contains($message, 'quota') || str_contains($message, '429')) {
            return 'cuota';
        }

        if (str_contains($message, 'Idle timeout') || str_contains($message, 'timed out')) {
            return 'timeout';
        }

        return 'error';
    }
}
