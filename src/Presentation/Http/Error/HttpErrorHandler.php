<?php

declare(strict_types=1);

namespace App\Presentation\Http\Error;

use App\Presentation\Http\Response\ResponseFormat;
use Yii;
use yii\web\ErrorHandler as YiiErrorHandler;
use yii\web\HttpException;
use yii\web\Response;

/**
 * Normalizes every handled failure into the project error envelope.
 *
 * The state code and the logging stay in the framework handler; this class only
 * converts the exception into the public error payload.
 */
class HttpErrorHandler extends YiiErrorHandler
{
    private ?ErrorResponseFactory $responseFactory = null;

    public function getResponseFactory(): ErrorResponseFactory
    {
        return $this->responseFactory ??= new ErrorResponseFactory();
    }

    public function setResponseFactory(ErrorResponseFactory $responseFactory): void
    {
        $this->responseFactory = $responseFactory;
    }

    /**
     * @param \Throwable $exception
     * @return array<string, mixed>
     */
    protected function convertExceptionToArray($exception): array
    {
        $status = $exception instanceof HttpException ? $exception->statusCode : 500;

        return $this->getResponseFactory()->build($exception, $status, $this->isDebug());
    }

    /**
     * Renders the envelope in the negotiated response format.
     *
     * Early failures (routing, method, unexpected errors) happen before the
     * controller behaviors, so this handler applies the same rule as
     * {@see \App\Presentation\Http\Response\ApiContentNegotiator}.
     *
     * If the response already left the server, rewriting it would corrupt the
     * client output: the failure was already logged when the exception reached
     * the handler, so there is nothing else to do.
     */
    protected function renderException($exception): void
    {
        $response = Yii::$app->getResponse();

        if ($response->isSent || headers_sent()) {
            return;
        }

        $format = ResponseFormat::select(Yii::$app->getRequest()->getAcceptableContentTypes())
            ?? ResponseFormat::JSON;

        $response->format = $format === ResponseFormat::XML
            ? Response::FORMAT_XML
            : Response::FORMAT_JSON;

        $headers = $response->getHeaders();
        if (!$headers->has('Vary')) {
            $headers->add('Vary', 'Accept');
        }

        parent::renderException($exception);
    }

    /**
     * Single place that reads the framework debug flag, so tests can double it.
     */
    protected function isDebug(): bool
    {
        return defined('YII_DEBUG') && (bool) YII_DEBUG;
    }
}
