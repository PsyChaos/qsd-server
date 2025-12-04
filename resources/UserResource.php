<?php

declare(strict_types=1);

namespace App\Resources;

use QSD\Attributes\QSDAction;
use QSD\Core\Resource\BaseResource;
use QSD\Core\Resource\Field;
use QSD\Core\Types\FieldType;

class UserResource extends BaseResource
{
    public function getName(): string
    {
        return 'User';
    }

    public function fields(): array
    {
        return [
            Field::make('id')->type(FieldType::ID)->required(),
            Field::make('name')->type(FieldType::String)->required(),
            Field::make('email')->type(FieldType::Email)->required(),
            Field::make('role')->type(FieldType::String)->nullable(),
            Field::make('created_at')->type(FieldType::DateTime)->nullable(),
        ];
    }

    #[QSDAction(name: 'ban')]
    public function ban($model, array $args): array
    {
        return [
            'id' => $model['id'],
            'name' => $model['name'],
            'status' => 'banned',
            'reason' => $args['reason'] ?? 'No reason provided',
            'banned_at' => date('Y-m-d H:i:s'),
        ];
    }

    #[QSDAction(name: 'promote')]
    public function promote($model, string $role): array
    {
        return [
            'id' => $model['id'],
            'name' => $model['name'],
            'old_role' => $model['role'] ?? 'user',
            'new_role' => $role,
            'promoted_at' => date('Y-m-d H:i:s'),
        ];
    }
}
