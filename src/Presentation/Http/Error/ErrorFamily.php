<?php

declare(strict_types=1);

namespace App\Presentation\Http\Error;

use yii\web\Response;

/**
 * Public catalog of error families.
 *
 * The string value is the public error code and part of the API contract.
 * Public messages are the framework's canonical HTTP status texts.
 * Changing a value, a status or a message is a contract change.
 */
enum ErrorFamily: string
{
    case BadRequest = 'bad_request';
    case Unauthorized = 'unauthorized';
    case Forbidden = 'forbidden';
    case NotFound = 'not_found';
    case MethodNotAllowed = 'method_not_allowed';
    case UnsupportedMediaType = 'unsupported_media_type';
    case ServerError = 'server_error';

    public function httpStatus(): int
    {
        return match ($this) {
            self::BadRequest => 400,
            self::Unauthorized => 401,
            self::Forbidden => 403,
            self::NotFound => 404,
            self::MethodNotAllowed => 405,
            self::UnsupportedMediaType => 415,
            self::ServerError => 500,
        };
    }

    public function publicMessage(): string
    {
        return Response::$httpStatuses[$this->httpStatus()] ?? 'Error';
    }
}
