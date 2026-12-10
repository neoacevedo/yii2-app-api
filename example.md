# Ejemplo: registro, login e index paginado (Clean Architecture + Yii 2.2)

Ejemplo ilustrativo para este proyecto. **No crea código real**: muestra dónde iría cada pieza y cómo se conectan respetando la regla de dependencias (`Domain/Application` sin Yii).

Incluye un `index` de usuarios con la **misma estructura que devuelve Yii2 por defecto** (`ActiveController` + `DataProvider`/`Serializer`): `items`, `_links`, `_meta`.

## Mapa de archivos (caso Auth/User)

```text
src/
  Domain/
    Entity/User.php
    Repository/UserRepository.php
    Service/PasswordHasher.php
    Exception/DomainException.php                (ya existe)
    Exception/UserAlreadyExistsException.php
    Exception/InvalidCredentialsException.php

  Application/
    UseCase/Auth/RegisterUser.php
    UseCase/Auth/LoginUser.php
    UseCase/User/ListUsers.php
    DTO/Auth/RegisterUserCommand.php
    DTO/Auth/LoginUserCommand.php
    DTO/Auth/AuthResultDTO.php
    DTO/Common/PageRequest.php
    DTO/Common/PaginatedResult.php
    DTO/User/UserListItemDTO.php
    Port/TokenIssuer.php                         (puerto de aplicación)
    Exception/ApplicationException.php            (ya existe)

  Infrastructure/
    Persistence/Record/UserRecord.php            (ActiveRecord, detalle Yii/DB)
    Persistence/DbUserRepository.php
    Security/NativePasswordHasher.php
    Security/RandomTokenIssuer.php
    Persistence/Migration/m260407_000000_create_user_table.php

  Presentation/
    Http/Controller/AuthController.php
    Http/Controller/UserController.php
    Http/Request/RegisterRequest.php
    Http/Request/LoginRequest.php

config/
  common.php                                     (agrega componente db)
  console.php                                    (registra ruta de migraciones)
  container.php                                  (bindings)
  web.php                                        (rutas)
```

> Nota: el ejemplo usa la estructura plana actual (`src/*`). Si se adopta `src/Modules/Auth/...` y `src/Modules/V1/...`, la misma separación por capas aplica dentro del módulo.

---

## 1) Domain (PHP puro, sin Yii)

```php
<?php
// src/Domain/Entity/User.php
declare(strict_types=1);

namespace App\Domain\Entity;

final class User
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $email,
        public readonly string $passwordHash,
        public readonly string $name,
        public readonly \DateTimeImmutable $createdAt,
    ) {}
}
```

```php
<?php
// src/Domain/Repository/UserRepository.php
declare(strict_types=1);

namespace App\Domain\Repository;

use App\Domain\Entity\User;

interface UserRepository
{
    public function findByEmail(string $email): ?User;
    public function save(User $user): User; // devuelve User con id asignado

    /**
     * @return array{items: list<User>, total: int}
     */
    public function findPaginated(int $limit, int $offset): array;
}
```

> El contrato devuelve datos agnósticos (lista + total). La forma `_links/_meta` estilo Yii REST se arma en Presentation.

```php
<?php
// src/Domain/Service/PasswordHasher.php
declare(strict_types=1);

namespace App\Domain\Service;

interface PasswordHasher
{
    public function hash(string $plainPassword): string;
    public function verify(string $plainPassword, string $passwordHash): bool;
}
```

```php
<?php
// src/Domain/Exception/UserAlreadyExistsException.php
declare(strict_types=1);

namespace App\Domain\Exception;

final class UserAlreadyExistsException extends DomainException {}
```

```php
<?php
// src/Domain/Exception/InvalidCredentialsException.php
declare(strict_types=1);

namespace App\Domain\Exception;

final class InvalidCredentialsException extends DomainException {}
```

---

## 2) Application (casos de uso + DTOs/puertos, sin Yii)

### 2.1 DTOs comunes de paginación (agnósticos)

```php
<?php
// src/Application/DTO/Common/PageRequest.php
declare(strict_types=1);

namespace App\Application\DTO\Common;

final class PageRequest
{
    public function __construct(
        public readonly int $page = 1,      // 1-based (como lo ve el cliente)
        public readonly int $perPage = 20,
    ) {}

    public function limit(): int
    {
        return max(1, $this->perPage);
    }

    public function offset(): int
    {
        return max(0, ($this->page - 1) * $this->limit());
    }
}
```

```php
<?php
// src/Application/DTO/Common/PaginatedResult.php
declare(strict_types=1);

namespace App\Application\DTO\Common;

final class PaginatedResult
{
    /**
     * @param list<array<string, mixed>> $items
     */
    public function __construct(
        public readonly array $items,
        public readonly int $totalCount,
        public readonly int $currentPage,
        public readonly int $perPage,
    ) {}

    public function pageCount(): int
    {
        return $this->totalCount > 0
            ? (int) ceil($this->totalCount / max(1, $this->perPage))
            : 0;
    }
}
```

### 2.2 Auth DTOs / puerto

```php
<?php
// src/Application/DTO/Auth/RegisterUserCommand.php
declare(strict_types=1);

namespace App\Application\DTO\Auth;

final class RegisterUserCommand
{
    public function __construct(
        public readonly string $email,
        public readonly string $password,
        public readonly string $name,
    ) {}
}
```

```php
<?php
// src/Application/DTO/Auth/LoginUserCommand.php
declare(strict_types=1);

namespace App\Application\DTO\Auth;

final class LoginUserCommand
{
    public function __construct(
        public readonly string $email,
        public readonly string $password,
    ) {}
}
```

```php
<?php
// src/Application/DTO/Auth/AuthResultDTO.php
declare(strict_types=1);

namespace App\Application\DTO\Auth;

final class AuthResultDTO
{
    public function __construct(
        public readonly int $userId,
        public readonly string $email,
        public readonly string $name,
        public readonly string $accessToken,
    ) {}

    /** @return array{user: array{id:int,email:string,name:string}, access_token:string} */
    public function toArray(): array
    {
        return [
            'user' => [
                'id' => $this->userId,
                'email' => $this->email,
                'name' => $this->name,
            ],
            'access_token' => $this->accessToken,
        ];
    }
}
```

```php
<?php
// src/Application/Port/TokenIssuer.php
declare(strict_types=1);

namespace App\Application\Port;

use App\Domain\Entity\User;

interface TokenIssuer
{
    public function issueFor(User $user): string;
}
```

### 2.3 DTO de listado

```php
<?php
// src/Application/DTO/User/UserListItemDTO.php
declare(strict_types=1);

namespace App\Application\DTO\User;

final class UserListItemDTO
{
    public function __construct(
        public readonly int $id,
        public readonly string $email,
        public readonly string $name,
        public readonly string $createdAt,
    ) {}

    /** @return array{id:int,email:string,name:string,created_at:string} */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
            'name' => $this->name,
            'created_at' => $this->createdAt,
        ];
    }
}
```

### 2.4 Casos de uso

```php
<?php
// src/Application/UseCase/Auth/RegisterUser.php
declare(strict_types=1);

namespace App\Application\UseCase\Auth;

use App\Application\DTO\Auth\AuthResultDTO;
use App\Application\DTO\Auth\RegisterUserCommand;
use App\Application\Port\TokenIssuer;
use App\Domain\Entity\User;
use App\Domain\Exception\UserAlreadyExistsException;
use App\Domain\Repository\UserRepository;
use App\Domain\Service\Clock;
use App\Domain\Service\PasswordHasher;

final class RegisterUser
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly PasswordHasher $passwordHasher,
        private readonly TokenIssuer $tokenIssuer,
        private readonly Clock $clock,
    ) {}

    public function __invoke(RegisterUserCommand $command): AuthResultDTO
    {
        $email = mb_strtolower(trim($command->email));

        if ($this->users->findByEmail($email) !== null) {
            throw new UserAlreadyExistsException('Email already registered.');
        }

        $user = $this->users->save(new User(
            id: null,
            email: $email,
            passwordHash: $this->passwordHasher->hash($command->password),
            name: trim($command->name),
            createdAt: $this->clock->now(),
        ));

        return new AuthResultDTO(
            userId: (int) $user->id,
            email: $user->email,
            name: $user->name,
            accessToken: $this->tokenIssuer->issueFor($user),
        );
    }
}
```

```php
<?php
// src/Application/UseCase/Auth/LoginUser.php
declare(strict_types=1);

namespace App\Application\UseCase\Auth;

use App\Application\DTO\Auth\AuthResultDTO;
use App\Application\DTO\Auth\LoginUserCommand;
use App\Application\Port\TokenIssuer;
use App\Domain\Exception\InvalidCredentialsException;
use App\Domain\Repository\UserRepository;
use App\Domain\Service\PasswordHasher;

final class LoginUser
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly PasswordHasher $passwordHasher,
        private readonly TokenIssuer $tokenIssuer,
    ) {}

    public function __invoke(LoginUserCommand $command): AuthResultDTO
    {
        $email = mb_strtolower(trim($command->email));
        $user = $this->users->findByEmail($email);

        if ($user === null || !$this->passwordHasher->verify($command->password, $user->passwordHash)) {
            // Mensaje genérico: no revelar si el email existe.
            throw new InvalidCredentialsException('Invalid credentials.');
        }

        return new AuthResultDTO(
            userId: (int) $user->id,
            email: $user->email,
            name: $user->name,
            accessToken: $this->tokenIssuer->issueFor($user),
        );
    }
}
```

```php
<?php
// src/Application/UseCase/User/ListUsers.php
declare(strict_types=1);

namespace App\Application\UseCase\User;

use App\Application\DTO\Common\PageRequest;
use App\Application\DTO\Common\PaginatedResult;
use App\Application\DTO\User\UserListItemDTO;
use App\Domain\Repository\UserRepository;

final class ListUsers
{
    public function __construct(private readonly UserRepository $users) {}

    public function __invoke(PageRequest $page): PaginatedResult
    {
        $result = $this->users->findPaginated($page->limit(), $page->offset());

        $items = array_map(
            static fn($user) => (new UserListItemDTO(
                id: (int) $user->id,
                email: $user->email,
                name: $user->name,
                createdAt: $user->createdAt->format(DATE_ATOM),
            ))->toArray(),
            $result['items'],
        );

        return new PaginatedResult(
            items: $items,
            totalCount: $result['total'],
            currentPage: $page->page,
            perPage: $page->limit(),
        );
    }
}
```

---

## 3) Infrastructure (Yii/DB/tecnología)

### 3.1 ActiveRecord (detalle de persistencia; NO es la entidad de dominio)

```php
<?php
// src/Infrastructure/Persistence/Record/UserRecord.php
declare(strict_types=1);

namespace App\Infrastructure\Persistence\Record;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property string $email
 * @property string $password_hash
 * @property string $name
 * @property string $created_at
 */
final class UserRecord extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%user}}';
    }
}
```

### 3.2 Repositorio (implementa el contrato; mapea Record <-> Entity)

```php
<?php
// src/Infrastructure/Persistence/DbUserRepository.php
declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Entity\User;
use App\Domain\Repository\UserRepository;
use App\Infrastructure\Persistence\Record\UserRecord;
use Yii;

final class DbUserRepository implements UserRepository
{
    public function findByEmail(string $email): ?User
    {
        $record = UserRecord::find()->where(['email' => $email])->one();
        return $record instanceof UserRecord ? $this->toEntity($record) : null;
    }

    public function save(User $user): User
    {
        $record = $user->id === null
            ? new UserRecord()
            : (UserRecord::findOne($user->id) ?? new UserRecord());

        $record->email = $user->email;
        $record->password_hash = $user->passwordHash;
        $record->name = $user->name;
        $record->created_at = $user->createdAt->format('Y-m-d H:i:s');

        if (!$record->save()) {
            // En un proyecto real: mapear errores de DB a excepción de infra/aplicación.
            throw new \RuntimeException('Unable to save user.');
        }

        return $this->toEntity($record);
    }

    /** @return array{items: list<User>, total: int} */
    public function findPaginated(int $limit, int $offset): array
    {
        $query = UserRecord::find()->orderBy(['id' => SORT_DESC]);
        $total = (int) (clone $query)->count('*', Yii::$app->db);

        $records = $query
            ->limit($limit)
            ->offset($offset)
            ->all();

        return [
            'items' => array_map(
                fn(UserRecord $record) => $this->toEntity($record),
                $records,
            ),
            'total' => $total,
        ];
    }

    private function toEntity(UserRecord $record): User
    {
        return new User(
            id: (int) $record->id,
            email: (string) $record->email,
            passwordHash: (string) $record->password_hash,
            name: (string) $record->name,
            createdAt: new \DateTimeImmutable((string) $record->created_at),
        );
    }
}
```

> Aquí se usa `ActiveQuery`/`ActiveRecord` de Yii como detalle de infraestructura. La interfaz del dominio no expone Yii. Para lecturas masivas (export/worker) podría usarse `batch()/each()` dentro del repositorio y devolver `iterable<User>`.

### 3.3 Servicios técnicos

```php
<?php
// src/Infrastructure/Security/NativePasswordHasher.php
declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Domain\Service\PasswordHasher;

final class NativePasswordHasher implements PasswordHasher
{
    public function hash(string $plainPassword): string
    {
        return password_hash($plainPassword, PASSWORD_DEFAULT);
    }

    public function verify(string $plainPassword, string $passwordHash): bool
    {
        return password_verify($plainPassword, $passwordHash);
    }
}
```

```php
<?php
// src/Infrastructure/Security/RandomTokenIssuer.php
declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Application\Port\TokenIssuer;
use App\Domain\Entity\User;

final class RandomTokenIssuer implements TokenIssuer
{
    public function issueFor(User $user): string
    {
        // Ejemplo mínimo. En producción: JWT firmado (exp, sub, iss) u opaque token persistido.
        return bin2hex(random_bytes(32));
    }
}
```

### 3.4 Migración (Infrastructure/Persistence/Migration)

```php
<?php
// src/Infrastructure/Persistence/Migration/m260407_000000_create_user_table.php
declare(strict_types=1);

namespace App\Infrastructure\Persistence\Migration;

use yii\db\Migration;

final class m260407_000000_create_user_table extends Migration
{
    public function safeUp(): void
    {
        $this->createTable('{{%user}}', [
            'id' => $this->primaryKey(),
            'email' => $this->string(190)->notNull()->unique(),
            'password_hash' => $this->string(255)->notNull(),
            'name' => $this->string(120)->notNull(),
            'created_at' => $this->dateTime()->notNull(),
        ]);
    }

    public function safeDown(): void
    {
        $this->dropTable('{{%user}}');
    }
}
```

---

## 4) Presentation (HTTP / Yii)

### 4.1 Request validation (Yii Model, solo en Presentation)

```php
<?php
// src/Presentation/Http/Request/RegisterRequest.php
declare(strict_types=1);

namespace App\Presentation\Http\Request;

use yii\base\Model;

final class RegisterRequest extends Model
{
    public string $email = '';
    public string $password = '';
    public string $name = '';

    /** @return array<int, mixed> */
    public function rules(): array
    {
        return [
            [['email', 'password', 'name'], 'required'],
            ['email', 'email'],
            ['email', 'string', 'max' => 190],
            ['password', 'string', 'min' => 8, 'max' => 72],
            ['name', 'string', 'min' => 2, 'max' => 120],
        ];
    }
}
```

```php
<?php
// src/Presentation/Http/Request/LoginRequest.php
declare(strict_types=1);

namespace App\Presentation\Http\Request;

use yii\base\Model;

final class LoginRequest extends Model
{
    public string $email = '';
    public string $password = '';

    /** @return array<int, mixed> */
    public function rules(): array
    {
        return [
            [['email', 'password'], 'required'],
            ['email', 'email'],
            ['password', 'string', 'min' => 1, 'max' => 72],
        ];
    }
}
```

### 4.2 Controller Auth (delgado)

```php
<?php
// src/Presentation/Http/Controller/AuthController.php
declare(strict_types=1);

namespace App\Presentation\Http\Controller;

use App\Application\DTO\Auth\LoginUserCommand;
use App\Application\DTO\Auth\RegisterUserCommand;
use App\Application\UseCase\Auth\LoginUser;
use App\Application\UseCase\Auth\RegisterUser;
use App\Presentation\Http\Request\LoginRequest;
use App\Presentation\Http\Request\RegisterRequest;
use App\Presentation\Http\Response\ApiResponse;
use Yii;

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

    /** @return array<string, mixed> */
    public function actionRegister(): array
    {
        $form = new RegisterRequest();
        $form->load((array) Yii::$app->request->getBodyParams(), '');

        if (!$form->validate()) {
            Yii::$app->response->statusCode = 422;
            return ApiResponse::error('Validation failed', 'validation_error', $form->getErrors());
        }

        $result = ($this->registerUser)(new RegisterUserCommand(
            email: $form->email,
            password: $form->password,
            name: $form->name,
        ));

        Yii::$app->response->statusCode = 201;
        return ApiResponse::success($result->toArray());
    }

    /** @return array<string, mixed> */
    public function actionLogin(): array
    {
        $form = new LoginRequest();
        $form->load((array) Yii::$app->request->getBodyParams(), '');

        if (!$form->validate()) {
            Yii::$app->response->statusCode = 422;
            return ApiResponse::error('Validation failed', 'validation_error', $form->getErrors());
        }

        $result = ($this->loginUser)(new LoginUserCommand(
            email: $form->email,
            password: $form->password,
        ));

        return ApiResponse::success($result->toArray());
    }
}
```

### 4.3 Controller Users (index con shape Yii2 REST)

```php
<?php
// src/Presentation/Http/Controller/UserController.php
declare(strict_types=1);

namespace App\Presentation\Http\Controller;

use App\Application\DTO\Common\PageRequest;
use App\Application\DTO\Common\PaginatedResult;
use App\Application\UseCase\User\ListUsers;
use Yii;
use yii\helpers\Url;

final class UserController extends ApiController
{
    public function __construct(
        $id,
        $module,
        private readonly ListUsers $listUsers,
        $config = [],
    ) {
        parent::__construct($id, $module, $config);
    }

    /**
     * GET /users?page=1&per-page=20
     *
     * Devuelve el shape por defecto de Yii2 REST (Serializer + DataProvider):
     * items + _links + _meta (totalCount, pageCount, currentPage, perPage).
     *
     * @return array<string, mixed>
     */
    public function actionIndex(): array
    {
        $page = max(1, (int) Yii::$app->request->getQueryParam('page', 1));
        $perPage = min(100, max(1, (int) Yii::$app->request->getQueryParam('per-page', 20)));

        $result = ($this->listUsers)(new PageRequest($page, $perPage));

        return $this->serializeCollection($result, 'user/index');
    }

    /**
     * Equivalente a la salida de yii\rest\Serializer para colecciones.
     *
     * @return array{items: list<array<string,mixed>>, _links: array<string,array{href:string}>, _meta: array{totalCount:int,pageCount:int,currentPage:int,perPage:int}}
     */
    private function serializeCollection(PaginatedResult $result, string $route): array
    {
        $pageCount = $result->pageCount();
        $current = $result->currentPage;
        $perPage = $result->perPage;

        $href = static fn(int $page) => Url::to([$route, 'page' => $page, 'per-page' => $perPage], true);

        $links = [
            'self' => ['href' => $href($current)],
        ];
        if ($current > 1) {
            $links['first'] = ['href' => $href(1)];
            $links['prev'] = ['href' => $href($current - 1)];
        }
        if ($pageCount > 0 && $current < $pageCount) {
            $links['next'] = ['href' => $href($current + 1)];
            $links['last'] = ['href' => $href($pageCount)];
        }

        // Opcional (compatibilidad total con Yii REST): headers X-Pagination-*
        $headers = Yii::$app->response->getHeaders();
        $headers->set('X-Pagination-Total-Count', (string) $result->totalCount);
        $headers->set('X-Pagination-Page-Count', (string) $pageCount);
        $headers->set('X-Pagination-Current-Page', (string) $current);
        $headers->set('X-Pagination-Per-Page', (string) $perPage);

        return [
            'items' => $result->items,
            '_links' => $links,
            '_meta' => [
                'totalCount' => $result->totalCount,
                'pageCount' => $pageCount,
                'currentPage' => $current,
                'perPage' => $perPage,
            ],
        ];
    }
}
```

> **Contrato:** este endpoint devuelve el shape Yii REST a nivel superior (igual que `IndexAction`). Esto es **distinto** del sobre `ApiResponse::success()` usado por `HealthController`. Si se quiere uniformidad total, hay que elegir un solo contrato (envolver también este en `success/data`, o migrar los demás al shape Yii REST) y normalizar errores igual.

---

## 5) Wiring (config)

### 5.1 `config/container.php` (composition root)

```php
<?php
declare(strict_types=1);

use App\Application\Port\TokenIssuer;
use App\Application\UseCase\Auth\LoginUser;
use App\Application\UseCase\Auth\RegisterUser;
use App\Application\UseCase\User\ListUsers;
use App\Domain\Repository\UserRepository;
use App\Domain\Service\Clock;
use App\Domain\Service\PasswordHasher;
use App\Infrastructure\Persistence\DbUserRepository;
use App\Infrastructure\Security\NativePasswordHasher;
use App\Infrastructure\Security\RandomTokenIssuer;
use yii\di\Container;

return [
    'definitions' => [
        Clock::class => SystemClock::class,
        PasswordHasher::class => NativePasswordHasher::class,
        TokenIssuer::class => RandomTokenIssuer::class,
        UserRepository::class => DbUserRepository::class,

        RegisterUser::class => static fn (Container $c): RegisterUser => new RegisterUser(
            users: $c->get(UserRepository::class),
            passwordHasher: $c->get(PasswordHasher::class),
            tokenIssuer: $c->get(TokenIssuer::class),
            clock: $c->get(Clock::class),
        ),
        LoginUser::class => static fn (Container $c): LoginUser => new LoginUser(
            users: $c->get(UserRepository::class),
            passwordHasher: $c->get(PasswordHasher::class),
            tokenIssuer: $c->get(TokenIssuer::class),
        ),
        ListUsers::class => static fn (Container $c): ListUsers => new ListUsers(
            users: $c->get(UserRepository::class),
        ),
    ],
    'singletons' => [],
];
```

### 5.2 `config/web.php` (rutas / controllerMap)

```php
use App\Presentation\Http\Controller\AuthController;
use App\Presentation\Http\Controller\UserController;

// ...
'controllerMap' => [
    'health' => HealthController::class,
    'auth' => AuthController::class,
    'user' => UserController::class,
],
// ...
'urlManager' => [
    'enablePrettyUrl' => true,
    'showScriptName' => false,
    'rules' => [
        'GET health' => 'health/index',
        'POST auth/register' => 'auth/register',
        'POST auth/login' => 'auth/login',
        'GET users' => 'user/index',
        'GET' => 'health/index',
    ],
],
```

### 5.3 `config/common.php` (DB; componente Yii = infraestructura)

```php
'components' => [
    'db' => [
        'class' => yii\db\Connection::class,
        'dsn' => (string) ($_ENV['DB_DSN'] ?? $_SERVER['DB_DSN'] ?? ''),
        'username' => (string) ($_ENV['DB_USERNAME'] ?? $_SERVER['DB_USERNAME'] ?? ''),
        'password' => (string) ($_ENV['DB_PASSWORD'] ?? $_SERVER['DB_PASSWORD'] ?? ''),
        'charset' => (string) ($_ENV['DB_CHARSET'] ?? $_SERVER['DB_CHARSET'] ?? 'utf8mb4'),
    ],
    // ... log/cache existentes
],
```

### 5.4 `config/console.php` (migraciones en Infrastructure)

```php
use yii\console\controllers\MigrateController;

return array_replace_recursive($common, [
    'controllerMap' => [
        'migrate' => [
            'class' => MigrateController::class,
            'migrationNamespaces' => [
                'App\\Infrastructure\\Persistence\\Migration',
            ],
            'migrationPath' => null,
        ],
    ],
    // ...errorHandler
]);
```

Comando: `php yii migrate`.

---

## 6) Ejemplos de request/response

### Registro (`POST /auth/register`)

Request:

```json
{ "email": "ana@example.com", "password": "secret123", "name": "Ana" }
```

Response `201` (sobre `ApiResponse::success`):

```json
{
  "success": true,
  "data": {
    "user": { "id": 1, "email": "ana@example.com", "name": "Ana" },
    "access_token": "<token>"
  }
}
```

### Index de usuarios (`GET /users?page=2&per-page=20`)

Response `200` (mismo shape que Yii2 REST por defecto):

```json
{
  "items": [
    {
      "id": 21,
      "email": "ana@example.com",
      "name": "Ana",
      "created_at": "2026-04-07T00:00:00+00:00"
    }
  ],
  "_links": {
    "self": { "href": "http://localhost:8080/users?page=2&per-page=20" },
    "first": { "href": "http://localhost:8080/users?page=1&per-page=20" },
    "prev": { "href": "http://localhost:8080/users?page=1&per-page=20" },
    "next": { "href": "http://localhost:8080/users?page=3&per-page=20" },
    "last": { "href": "http://localhost:8080/users?page=10&per-page=20" }
  },
  "_meta": {
    "totalCount": 200,
    "pageCount": 10,
    "currentPage": 2,
    "perPage": 20
  }
}
```

Headers (opcionales, mismo estilo Yii2): `X-Pagination-Total-Count`, `X-Pagination-Page-Count`, `X-Pagination-Current-Page`, `X-Pagination-Per-Page`.

> Esto replica el contrato de `yii\rest\IndexAction`/`Serializer`: `items` + `_links` (`self`/`first`/`prev`/`next`/`last` según corresponda) + `_meta` (`totalCount`/`pageCount`/`currentPage`/`perPage`).

---

## 7) Errores: normalización recomendada (Presentation)

Hoy el handler por defecto de Yii no devuelve el sobre del proyecto. Para alinear:

```php
<?php
// src/Presentation/Http/ErrorHandler.php (ejemplo)
declare(strict_types=1);

namespace App\Presentation\Http;

use App\Domain\Exception\InvalidCredentialsException;
use App\Domain\Exception\UserAlreadyExistsException;
use App\Presentation\Http\Response\ApiResponse;
use Yii;
use yii\web\ErrorHandler as YiiErrorHandler;
use yii\web\HttpException;

final class ErrorHandler extends YiiErrorHandler
{
    protected function convertExceptionToArray($exception): array
    {
        $status = $exception instanceof HttpException ? $exception->statusCode : 500;
        $code = 'server_error';
        $message = 'Internal server error.';
        $details = [];

        if ($exception instanceof InvalidCredentialsException) {
            $status = 401;
            $code = 'invalid_credentials';
            $message = $exception->getMessage();
        } elseif ($exception instanceof UserAlreadyExistsException) {
            $status = 409;
            $code = 'user_already_exists';
            $message = $exception->getMessage();
        } elseif ($exception instanceof HttpException) {
            $code = 'http_error';
            $message = $exception->getMessage();
        } elseif (YII_DEBUG) {
            $message = $exception->getMessage();
        }

        Yii::$app->response->statusCode = $status;
        return ApiResponse::error($message, $code, $details);
    }
}
```

Registro en `config/web.php`: `'errorHandler' => ['class' => App\Presentation\Http\ErrorHandler::class]`.

> Si eliges el contrato Yii REST como estándar, el error también debería normalizarse al formato que esperan tus clientes (y ser consistente con el éxito). La decisión de contrato (sobre `success/data` vs shape Yii REST) debe ser explícita.

---

## 8) Test unitario del caso de uso (sin Yii/bootstrap de app)

```php
<?php
// tests/Unit/Application/UseCase/User/ListUsersTest.php
declare(strict_types=1);

namespace Tests\Unit\Application\UseCase\User;

use App\Application\DTO\Common\PageRequest;
use App\Application\UseCase\User\ListUsers;
use App\Domain\Entity\User;
use App\Domain\Repository\UserRepository;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class ListUsersTest extends TestCase
{
    public function testItReturnsPaginatedUsers(): void
    {
        $repo = new class implements UserRepository {
            public function findByEmail(string $email): ?User { return null; }
            public function save(User $user): User { return $user; }
            public function findPaginated(int $limit, int $offset): array
            {
                return [
                    'items' => [
                        new User(1, 'ana@example.com', 'hash', 'Ana', new DateTimeImmutable('2026-01-01T00:00:00+00:00')),
                    ],
                    'total' => 1,
                ];
            }
        };

        $result = (new ListUsers($repo))(new PageRequest(page: 1, perPage: 20));

        self::assertSame(1, $result->totalCount);
        self::assertSame(1, $result->currentPage);
        self::assertSame(20, $result->perPage);
        self::assertSame(1, $result->pageCount());
        self::assertSame('ana@example.com', $result->items[0]['email']);
    }
}
```

El test corre con `composer test` / el filtro de PHPUnit indicado en `AGENTS.md`, sin levantar Yii.

---

## 9) Variante: usar `yii\data\Pagination` y `yii\data\Sort` en Presentation (sin romper la arquitectura)

Los objetos `yii\data\Pagination` y `yii\data\Sort` **sí** se pueden usar, pero solo en la capa de **Presentation** (son detalles de Yii/HTTP). **No** deben devolverse desde el caso de uso ni entrar a `Domain/Application`.

La regla práctica:
- **Application** recibe/devuelve datos agnósticos (`PageRequest`, `PaginatedResult`, `SortCriteria`).
- **Presentation** instancia `Pagination`/`Sort`, los usa para leer parámetros, generar `_links`/`_meta`/headers y traducir el sort a un valor agnóstico que el caso de uso entienda.
- **Infrastructure** aplica `limit/offset/orderBy` recibidos como datos primitivos/DTO.

### 9.1 DTO agnóstico de orden (Application)

```php
<?php
// src/Application/DTO/Common/SortCriteria.php
declare(strict_types=1);

namespace App\Application\DTO\Common;

final class SortCriteria
{
    /**
     * @param array<string, 'asc'|'desc'> $orders  ej. ['created_at' => 'desc', 'id' => 'desc']
     */
    public function __construct(public readonly array $orders = []) {}
}
```

El caso de uso lo recibe (o recibe un valor ya validado) y lo pasa al repositorio:

```php
// Ejemplo de firma
public function __invoke(PageRequest $page, SortCriteria $sort): PaginatedResult
{
    $result = $this->users->findPaginated($page->limit(), $page->offset(), $sort->orders);
    // ... mapear a PaginatedResult
}
```

### 9.2 Controller usando `Pagination` y `Sort` de Yii (Presentation)

```php
<?php
// src/Presentation/Http/Controller/UserController.php (variante)
declare(strict_types=1);

namespace App\Presentation\Http\Controller;

use App\Application\DTO\Common\PageRequest;
use App\Application\DTO\Common\PaginatedResult;
use App\Application\DTO\Common\SortCriteria;
use App\Application\UseCase\User\ListUsers;
use Yii;
use yii\data\Pagination;
use yii\data\Sort;

final class UserController extends ApiController
{
    public function __construct(
        $id,
        $module,
        private readonly ListUsers $listUsers,
        $config = [],
    ) {
        parent::__construct($id, $module, $config);
    }

    /** @return array<string, mixed> */
    public function actionIndex(): array
    {
        // Sort de Yii: solo en Presentation. Define atributos permitidos (whitelist).
        $sort = new Sort([
            'attributes' => [
                'id',
                'name',
                'created_at',
                'email',
            ],
            'defaultOrder' => ['id' => SORT_DESC],
            'params' => Yii::$app->request->getQueryParams(),
        ]);

        // Paginación de Yii: primero con valores seguros para consultar.
        $pagination = new Pagination([
            'pageParam' => 'page',
            'pageSizeParam' => 'per-page',
            'defaultPageSize' => 20,
            'pageSizeLimit' => [1, 100],
            'params' => Yii::$app->request->getQueryParams(),
        ]);

        // Traducir Sort de Yii -> DTO agnóstico para Application.
        // getOrders() devuelve ej. ['name' => SORT_ASC] (constantes Yii); se normaliza.
        $orders = [];
        foreach ($sort->getOrders() as $attribute => $direction) {
            $orders[$attribute] = $direction === SORT_DESC ? 'desc' : 'asc';
        }

        // El caso de uso NO recibe objetos Yii.
        $result = ($this->listUsers)(
            new PageRequest(page: $pagination->getPage() + 1, perPage: $pagination->getPageSize()),
            new SortCriteria($orders),
        );

        // Completar el objeto Pagination con el total real para construir links/meta.
        $pagination->totalCount = $result->totalCount;
        $pagination->setPage($result->currentPage - 1);
        $pagination->setPageSize($result->perPage);

        return $this->serializeCollection($result, $pagination, $sort);
    }

    /** @return array<string, mixed> */
    private function serializeCollection(PaginatedResult $result, Pagination $pagination, Sort $sort): array
    {
        $request = Yii::$app->request;
        $headers = Yii::$app->response->getHeaders();
        $headers->set('X-Pagination-Total-Count', (string) $pagination->totalCount);
        $headers->set('X-Pagination-Page-Count', (string) $pagination->getPageCount());
        $headers->set('X-Pagination-Current-Page', (string) ($pagination->getPage() + 1));
        $headers->set('X-Pagination-Per-Page', (string) $pagination->getPageSize());

        // $pagination->getLinks() devuelve links absolutos; las claves son las de Yii (self, first, last, prev, next).
        $links = [];
        foreach ($pagination->getLinks(true) as $rel => $href) {
            $links[$rel] = ['href' => $href];
        }

        return [
            'items' => $result->items,
            '_links' => $links,
            '_meta' => [
                'totalCount' => $pagination->totalCount,
                'pageCount' => $pagination->getPageCount(),
                'currentPage' => $pagination->getPage() + 1,
                'perPage' => $pagination->getPageSize(),
                // Opcional: exponer sort actual (forma amigable para clientes).
                'sort' => $sort->getAttributeOrders(),
            ],
        ];
    }
}
```

### 9.3 Qué gana / qué evita esta variante

- **Gana**: reutiliza la lógica probada de Yii para leer `page`/`per-page`, límites (`pageSizeLimit`), links absolutos y ordenamiento permitido (whitelist de atributos).
- **Evita**: que `yii\data\Pagination`/`Sort` contaminen Application/Domain. El use case sigue recibiendo `PageRequest` + `SortCriteria` (o datos equivalentes).
- **Detalle importante**: `getLinks()` y `getPage()` dependen de `totalCount`; por eso el `Pagination` se completa *después* de obtener el `PaginatedResult`.
- **Sort seguro**: no pases `sort` crudo de la query al repositorio; el `Sort` de Yii (en Presentation) actúa como whitelist y produce solo atributos permitidos, que luego se traducen a `SortCriteria`.

---

## Resumen de decisiones que refleja el ejemplo

- **ActiveRecord** se usa solo en Infrastructure (`UserRecord`) como detalle de DB; el dominio trabaja con `User` + `UserRepository`.
- **ActiveQuery** se usa dentro del repositorio (`findPaginated` con `count/limit/offset`); para lecturas masivas se puede usar `batch()/each()` internamente. La interfaz no expone Yii.
- **Index paginado**: el caso de uso devuelve `PaginatedResult` agnóstico; el controller lo serializa al shape Yii REST (`items`, `_links`, `_meta`) como haría `IndexAction`.
- **Pagination/Sort de Yii**: pueden usarse en Presentation para construir links/meta/sort (variante sección 9), pero nunca como retorno/tipo de Application o Domain.
- **Validación de request**: `yii\base\Model` en Presentation; **invariantes** en Domain/Application.
- **Errores**: normalizar con un `ErrorHandler` de Presentation que devuelva un contrato consistente.
- **Migraciones**: en `src/Infrastructure/Persistence/Migration/`, registradas por `migrationNamespaces` en consola.
- **Módulos/versionado** (opcional): encaja como `src/Modules/Auth` y `src/Modules/V1/...` (PSR-4 `App\Modules\...`), manteniendo la misma separación por capas.
