<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\App;
use App\Models\Tenant;
use App\Models\StaffUser;

class AuthController {
    public function __construct(private App $app) {}

    public function showSignup(array $params=[]): void { $this->app->view('auth/signup'); }
    public function showLogin(array $params=[]): void { $this->app->view('auth/login'); }

    private function validatePassword(string $password): bool {
        $min = (int)($this->app->config['security']['password_min_length'] ?? 10);
        return strlen($password) >= $min && preg_match('/[A-Z]/', $password) && preg_match('/[a-z]/', $password) && preg_match('/[0-9]/', $password);
    }

    public function signup(array $params=[]): void {
        $this->app->verifyCsrf();
        $companyName = trim($_POST['company_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $industry = trim($_POST['industry_type'] ?? 'general');
        if ($companyName === '' || $email === '' || $password === '') {
            $this->app->setFlash('All fields are required.','error'); $this->app->redirect('/signup');
        }
        if (!$this->validatePassword($password)) {
            $this->app->setFlash('Password must include upper/lowercase letters and a number.','error'); $this->app->redirect('/signup');
        }
        $tenantModel = new Tenant($this->app->db);
        if ($tenantModel->findByEmail($email) || (new StaffUser($this->app->db))->findByEmail($email)) {
            $this->app->setFlash('Email already exists.','error'); $this->app->redirect('/login');
        }
        $tenantId = $tenantModel->create($companyName, $email, $password, $industry);
        $staffId = (new StaffUser($this->app->db))->create($tenantId, 'Owner', $email, $password, 'owner');
        $this->app->loginUser([
            'id'=>$staffId,
            'tenant_id'=>$tenantId,
            'company_name'=>$companyName,
            'email'=>$email,
            'industry_type'=>$industry,
            'role'=>'owner',
            'full_name'=>'Owner',
        ]);
        $this->app->logAudit($tenantId, 'signup', 'tenant', $tenantId, ['email' => $email]);
        $this->app->setFlash('Account created successfully.');
        $this->app->redirect('/dashboard');
    }

    public function login(array $params=[]): void {
        $this->app->verifyCsrf();
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $staff = (new StaffUser($this->app->db))->findByEmail($email);
        if (!$staff || !password_verify($password, $staff['password_hash'])) {
            $this->app->setFlash('Invalid credentials.','error'); $this->app->redirect('/login');
        }
        $this->app->loginUser([
            'id'=>(int)$staff['id'],
            'tenant_id'=>(int)$staff['tenant_id'],
            'company_name'=>$staff['company_name'],
            'email'=>$staff['email'],
            'industry_type'=>$staff['industry_type'],
            'role'=>$staff['role'],
            'full_name'=>$staff['full_name'],
        ]);
        $this->app->logAudit((int)$staff['tenant_id'], 'login', 'staff_user', (int)$staff['id'], ['role' => $staff['role']]);
        $this->app->setFlash('Welcome back.');
        $this->app->redirect('/dashboard');
    }

    public function logout(array $params=[]): void {
        if (!empty($_SESSION['user']['tenant_id'])) {
            $this->app->logAudit((int)$_SESSION['user']['tenant_id'], 'logout', 'staff_user', (int)($_SESSION['user']['id'] ?? 0));
        }
        $this->app->logoutUser();
        header('Location: /'); exit;
    }
}
