<?php

declare(strict_types=1);

namespace App\Presentation\Http\Request;

use yii\base\Model;

/**
 * Registration input validation (delivery concern only).
 */
final class RegisterRequest extends Model
{
    public string $username = '';
    public string $password = '';

    /**
     * @return array<int, mixed>
     */
    public function rules(): array
    {
        return [
            [['username', 'password'], 'required'],
            ['username', 'string', 'min' => 2, 'max' => 50],
            ['password', 'string', 'min' => 8, 'max' => 72],
        ];
    }
}
