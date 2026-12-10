<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controller;

use App\Application\DTO\Auth\LoginUserCommand;
use App\Application\DTO\Auth\RegisterUserCommand;
use App\Application\UseCase\Auth\LoginUser;
use App\Application\UseCase\Auth\RegisterUser;
use App\Domain\Exception\InvalidCredentialsException;
use App\Domain\Exception\UserAlreadyExistsException;
use App\Presentation\Http\Error\ErrorFamily;
use App\Presentation\Http\Request\LoginRequest;
use App\Presentation\Http\Request\RegisterRequest;
use App\Presentation\Http\Response\ApiResponse;
use Yii;
use yii\base\Model;

/**
 * Registration and login endpoints.
 *
 * Expected endpoint failures are answered here on purpose: they are part of
 * this endpoint's contract, so they never reach the global error handler.
 * Statuses and codes come from the published catalog (docs/api-errors.md).
 */
final class AuthController extends ApiController
{
    public function __construct(
        $id,
        $module,
        private readonly RegisterUser $registerUser,
        private readonly LoginUser $loginUser,
        $config = [],
    ) {
        parent::__construct($id, $module, $config);
    }

    /**
     * POST /auth/register
     *
     * @return array<string, mixed>
     */
    public function actionRegister(): array
    {
        $form = new RegisterRequest();
        $form->load((array) Yii::$app->request->getBodyParams(), '');

        if (!$form->validate()) {
            return $this->validationFailure($form);
        }

        try {
            $result = ($this->registerUser)(new RegisterUserCommand(
                username: $form->username,
                password: $form->password,
            ));
        } catch (UserAlreadyExistsException $exception) {
            // 409 is not a catalogued family: status is kept, family is `bad_request`.
            return $this->failure(409, ErrorFamily::BadRequest, $exception->getMessage());
        }

        Yii::$app->response->statusCode = 201;

        return ApiResponse::success($result->toArray());
    }

    /**
     * POST /auth/login
     *
     * @return array<string, mixed>
     */
    public function actionLogin(): array
    {
        $form = new LoginRequest();
        $form->load((array) Yii::$app->request->getBodyParams(), '');

        if (!$form->validate()) {
            return $this->validationFailure($form);
        }

        try {
            $result = ($this->loginUser)(new LoginUserCommand(
                username: $form->username,
                password: $form->password,
            ));
        } catch (InvalidCredentialsException $exception) {
            return $this->failure(401, ErrorFamily::Unauthorized, $exception->getMessage());
        }

        return ApiResponse::success($result->toArray());
    }

    /**
     * @return array<string, mixed>
     */
    private function validationFailure(Model $form): array
    {
        return $this->failure(400, ErrorFamily::BadRequest, 'Validation failed.', $form->getErrors());
    }

    /**
     * @param array<string, mixed> $details
     * @return array<string, mixed>
     */
    private function failure(int $status, ErrorFamily $family, string $message, array $details = []): array
    {
        Yii::$app->response->statusCode = $status;

        return ApiResponse::error($message, $family->value, $status, $details);
    }
}
