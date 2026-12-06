<?php

use common\rbac\Migration;
use yii\rbac\DbManager;

/** Retire the previous export-only permission; export now uses resident.create. */
class m261206_170000_remove_resident_export_permission extends Migration
{
    public function up()
    {
        if (!$this->auth instanceof DbManager) {
            throw new \RuntimeException('Database RBAC manager required.');
        }
        $this->auth->invalidateCache();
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

    public function down()
    {
        // Do not recreate possibly customized grants without their original state.
        echo "The retired export permission cannot be restored automatically.\n";
        return false;
    }
}
