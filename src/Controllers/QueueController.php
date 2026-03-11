<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\App;
use App\Models\QueueJob;

class QueueController {
    public function __construct(private App $app) {}
    public function enqueueTest(array $params=[]): void {
        $this->app->requireRole(['owner','admin']);
        $this->app->verifyCsrf();
        $user = $this->app->user();
        (new QueueJob($this->app->db))->create((int)$user['tenant_id'], 'manual_test', ['created_by' => $user['email']]);
        $this->app->setFlash('Test queue job created.');
        $this->app->redirect('/dashboard');
    }
}
