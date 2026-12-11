<?php

namespace App\Controllers;

class DashboardController extends BaseController
{
    public function index(): string { $u=service('auth')->utilisateur(); return view('dashboard/index',['title'=>'Tableau de bord','dashboard'=>service('notifications')->dashboard((int)$u['id']),'notifications'=>service('notifications')->liste((int)$u['id'],true)]); }
}
