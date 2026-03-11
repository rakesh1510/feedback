<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\App;
use App\Models\FeedbackForm;
use App\Models\FeedbackResponse;
use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\StaffUser;

class DashboardController {
    public function __construct(private App $app) {}
    public function home(array $params=[]): void { $this->app->view('dashboard/home'); }

    public function index(array $params=[]): void {
        $this->app->requireAuth();
        $user = $this->app->user();
        $tenantId = (int)$user['tenant_id'];
        $formModel = new FeedbackForm($this->app->db);
        $responseModel = new FeedbackResponse($this->app->db);
        $tenantModel = new Tenant($this->app->db);
        $forms = $formModel->byTenant($tenantId);
        $stats = $responseModel->statsByTenant($tenantId);
        $recent = $responseModel->recentByTenant($tenantId);
        $trend = $responseModel->dailyTrendByTenant($tenantId);
        $auditLogs = (new AuditLog($this->app->db))->recentByTenant($tenantId);
        $tenant = $tenantModel->findById($tenantId);
        $staffCount = count((new StaffUser($this->app->db))->byTenant($tenantId));
        $this->app->view('dashboard/index', compact('user','forms','stats','recent','trend','auditLogs','tenant','staffCount'));
    }
}
