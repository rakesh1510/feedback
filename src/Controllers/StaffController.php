<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\App;
use App\Models\StaffUser;

class StaffController {
    public function __construct(private App $app) {}

    public function index(array $params=[]): void {
        $this->app->requireRole(['owner','admin']);
        $user = $this->app->user();
        $staff = (new StaffUser($this->app->db))->byTenant((int)$user['tenant_id']);
        $this->app->view('staff/index', compact('staff', 'user'));
    }

    public function create(array $params=[]): void {
        $this->app->requireRole(['owner','admin']);
        $this->app->verifyCsrf();
        $user = $this->app->user();
        $name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = trim($_POST['role'] ?? 'viewer');
        $password = $_POST['password'] ?? '';
        if ($name === '' || $email === '' || $password === '') {
            $this->app->setFlash('Name, email, and password are required.', 'error');
            $this->app->redirect('/staff');
        }
        $model = new StaffUser($this->app->db);
        if ($model->emailExistsForTenant((int)$user['tenant_id'], $email)) {
            $this->app->setFlash('Email already exists in this tenant.', 'error');
            $this->app->redirect('/staff');
        }
        $id = $model->create((int)$user['tenant_id'], $name, $email, $password, $role);
        $this->app->logAudit((int)$user['tenant_id'], 'create', 'staff_user', $id, ['role'=>$role, 'email'=>$email]);
        $this->app->setFlash('Staff user created.');
        $this->app->redirect('/staff');
    }

    public function update(array $params=[]): void {
        $this->app->requireRole(['owner','admin']);
        $this->app->verifyCsrf();
        $user = $this->app->user();
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = trim($_POST['role'] ?? 'viewer');
        $active = ($_POST['is_active'] ?? '1') === '1';
        (new StaffUser($this->app->db))->update((int)$user['tenant_id'], $id, $name, $email, $role, $active);
        $this->app->logAudit((int)$user['tenant_id'], 'update', 'staff_user', $id, ['role'=>$role, 'active'=>$active]);
        $this->app->setFlash('Staff user updated.');
        $this->app->redirect('/staff');
    }

    public function delete(array $params=[]): void {
        $this->app->requireRole(['owner']);
        $this->app->verifyCsrf();
        $user = $this->app->user();
        $id = (int)($_POST['id'] ?? 0);
        if ($id === (int)$user['id']) {
            $this->app->setFlash('You cannot delete yourself.', 'error');
            $this->app->redirect('/staff');
        }
        (new StaffUser($this->app->db))->delete((int)$user['tenant_id'], $id);
        $this->app->logAudit((int)$user['tenant_id'], 'delete', 'staff_user', $id);
        $this->app->setFlash('Staff user deleted.');
        $this->app->redirect('/staff');
    }
}
