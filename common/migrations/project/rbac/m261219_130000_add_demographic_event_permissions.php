<?php

use common\models\User;
use common\rbac\Migration;
use yii\rbac\DbManager;

class m261219_130000_add_demographic_event_permissions extends Migration
{
    private const MODULES = ['residentMoveIn', 'residentMoveOut', 'birth'];
    private const ACTIONS = ['index', 'view', 'create', 'update'];

    public function up()
    {
        $this->auth->invalidateCache();
        $roles = [
            $this->auth->getRole(User::ROLE_ADMINISTRATOR),
            $this->auth->getRole(User::ROLE_MANAGER),
            $this->auth->getRole(User::ROLE_USER),
        ];
        if (in_array(null, $roles, true)) {
            throw new \RuntimeException('Apply starter-kit RBAC migrations before project permissions.');
        }

        foreach ($this->permissionNames() as $name) {
            if ($this->auth->getPermission($name) !== null || $this->auth->getRole($name) !== null) {
                throw new \RuntimeException('RBAC item already exists: ' . $name);
            }
        }

        $this->transaction(function () use ($roles) {
            foreach ($this->permissionNames() as $name) {
                $permission = $this->auth->createPermission($name);
                $permission->description = 'Allow ' . str_replace('.', ': ', $name);
                if (!$this->auth->add($permission)) {
                    throw new \RuntimeException('Unable to create permission: ' . $name);
                }
                foreach ($roles as $role) {
                    if (!$this->auth->hasChild($role, $permission) && !$this->auth->addChild($role, $permission)) {
                        throw new \RuntimeException('Unable to grant permission: ' . $name . ' to ' . $role->name);
                    }
                }
            }
        });
    }

    public function down()
    {
        $this->auth->invalidateCache();
        $this->transaction(function () {
            foreach (array_reverse($this->permissionNames()) as $name) {
                $permission = $this->auth->getPermission($name);
                if ($permission !== null && !$this->auth->remove($permission)) {
                    throw new \RuntimeException('Unable to remove permission: ' . $name);
                }
            }
        });
    }

    private function permissionNames(): array
    {
        $names = [];
        foreach (self::MODULES as $module) {
            foreach (self::ACTIONS as $action) {
                $names[] = $module . '.' . $action;
            }
        }
        return $names;
    }

    private function transaction(callable $operation): void
    {
        if (!$this->auth instanceof DbManager) {
            throw new \RuntimeException('This migration requires the configured database RBAC manager.');
        }

        try {
            $this->auth->db->transaction(static function () use ($operation) {
                $operation();
            });
        } finally {
            $this->auth->invalidateCache();
        }
    }
}
