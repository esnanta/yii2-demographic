<?php

use common\models\User;
use common\rbac\Migration;
use yii\rbac\DbManager;

class m261206_160000_add_resident_export_permission extends Migration
{
    public function up()
    {
        $this->auth->invalidateCache();
        $admin = $this->auth->getRole(User::ROLE_ADMINISTRATOR);
        $manager = $this->auth->getRole(User::ROLE_MANAGER);
        if (!$admin || !$manager || !$this->auth instanceof DbManager) {
            throw new \RuntimeException('Apply starter-kit RBAC migrations first.');
        }
        if ($this->auth->getPermission('resident.export') || $this->auth->getRole('resident.export')) {
            throw new \RuntimeException('RBAC item already exists: resident.export');
        }
        try {
            $this->auth->db->transaction(function () use ($admin, $manager) {
                $permission = $this->auth->createPermission('resident.export');
                $permission->description = 'Allow resident: export';
                if (!$this->auth->add($permission)) {
                    throw new \RuntimeException('Unable to create resident.export.');
                }
                foreach ([$admin, $manager] as $role) {
                    if (!$this->auth->hasChild($role, $permission) && !$this->auth->addChild($role, $permission)) {
                        throw new \RuntimeException('Unable to grant resident.export.');
                    }
                }
            });
        } finally {
            $this->auth->invalidateCache();
        }
    }

    public function down()
    {
        $this->auth->invalidateCache();
        if (!$this->auth instanceof DbManager) {
            throw new \RuntimeException('Database RBAC manager required.');
        }
        try {
            $this->auth->db->transaction(function () {
                $permission = $this->auth->getPermission('resident.export');
                if ($permission !== null && !$this->auth->remove($permission)) {
                    throw new \RuntimeException('Unable to remove resident.export.');
                }
            });
        } finally {
            $this->auth->invalidateCache();
        }
    }
}
