<?php

use common\models\User;
use common\rbac\Migration;
use yii\rbac\DbManager;

class m261201_110000_init_demographic_permissions extends Migration
{
    private const MASTER_MODULES = [
        'religion', 'education', 'occupation', 'nationality', 'income', 'disability',
        'province', 'regency', 'district', 'village',
    ];

    private const TRANSACTION_MODULES = [
        'resident', 'family', 'familyMember', 'familyCard',
        'residentDisability', 'marriage', 'deceased',
    ];

    private const CRUD_ACTIONS = ['index', 'view', 'create', 'update', 'delete'];
    private const USER_MASTER_ACTIONS = ['index', 'view'];
    private const USER_TRANSACTION_ACTIONS = ['index', 'view', 'create', 'update'];

    public function up()
    {
        $this->auth->invalidateCache();
        $admin = $this->auth->getRole(User::ROLE_ADMINISTRATOR);
        $manager = $this->auth->getRole(User::ROLE_MANAGER);
        $user = $this->auth->getRole(User::ROLE_USER);

        if (!$admin || !$manager || !$user) {
            throw new \RuntimeException('Apply starter-kit RBAC migrations before project permissions.');
        }

        $permissions = $this->permissionNames();
        // Refuse collisions so rollback cannot remove permissions owned by another migration.
        foreach ($permissions as $name) {
            if ($this->auth->getPermission($name) !== null || $this->auth->getRole($name) !== null) {
                throw new \RuntimeException('RBAC item already exists: ' . $name);
            }
        }

        $userPermissions = $this->userPermissionNames();
        $this->transaction(function () use ($admin, $manager, $user, $userPermissions) {
            foreach ($this->permissionNames() as $name) {
                $permission = $this->auth->createPermission($name);
                $permission->description = 'Allow ' . str_replace('.', ': ', $name);
                if (!$this->auth->add($permission)) {
                    throw new \RuntimeException('Unable to create permission: ' . $name);
                }
                if (!$this->auth->hasChild($admin, $permission) && !$this->auth->addChild($admin, $permission)) {
                    throw new \RuntimeException('Unable to grant administrator permission: ' . $name);
                }

                if (!$this->auth->hasChild($manager, $permission)
                    && !$this->auth->addChild($manager, $permission)) {
                    throw new \RuntimeException('Unable to grant manager permission: ' . $name);
                }

                if (in_array($name, $userPermissions, true)
                    && !$this->auth->hasChild($user, $permission)
                    && !$this->auth->addChild($user, $permission)) {
                    throw new \RuntimeException('Unable to grant user permission: ' . $name);
                }
            }
        });

        echo sprintf("Created %d permissions. Administrator and manager: CRUD.\n", count($permissions));
        echo sprintf("User: %d permissions (master read-only; transaction without delete).\n", count($userPermissions));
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

        echo "Removed project permissions; starter-kit roles and permissions retained.\n";
    }

    private function permissionNames(): array
    {
        $names = [];
        foreach (array_merge(self::MASTER_MODULES, self::TRANSACTION_MODULES) as $module) {
            foreach (self::CRUD_ACTIONS as $action) {
                $names[] = $module . '.' . $action;
            }
        }

        return $names;
    }

    private function userPermissionNames(): array
    {
        $names = [];
        foreach (self::MASTER_MODULES as $module) {
            foreach (self::USER_MASTER_ACTIONS as $action) {
                $names[] = $module . '.' . $action;
            }
        }
        foreach (self::TRANSACTION_MODULES as $module) {
            foreach (self::USER_TRANSACTION_ACTIONS as $action) {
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
