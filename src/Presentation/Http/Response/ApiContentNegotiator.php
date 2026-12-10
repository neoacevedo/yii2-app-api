<?php

declare(strict_types=1);

namespace App\Presentation\Http\Response;

use yii\filters\ContentNegotiator;
use yii\web\NotAcceptableHttpException;
use yii\web\Response;

/**
 * Response format negotiation for the API controllers.
 *
 * Unlike the framework's negotiator, the decision comes from
 * {@see ResponseFormat}: JSON is the default and ties resolve to JSON, as the
 * public contract states. A 406 is raised when nothing acceptable is supported.
 */
final class ApiContentNegotiator extends ContentNegotiator
{
    /**
     * @param \yii\web\Request $request
     * @param \yii\web\Response $response
     * @throws NotAcceptableHttpException when no supported format is acceptable
     */
    protected function negotiateContentType($request, $response): void
    {
        $format = ResponseFormat::select($request->getAcceptableContentTypes());

        if ($format === null) {
            // The 406 body is served in JSON: the client rejected every
            // supported format, so the default is the safest representation.
            $response->format = Response::FORMAT_JSON;
            $response->acceptMimeType = 'application/json';
            $response->acceptParams = [];

            throw new NotAcceptableHttpException('None of your requested content types is supported.');
        }

        $isXml = $format === ResponseFormat::XML;

        $response->format = $isXml ? Response::FORMAT_XML : Response::FORMAT_JSON;
        $response->acceptMimeType = $isXml ? 'application/xml' : 'application/json';
        $response->acceptParams = [];
    }
}
