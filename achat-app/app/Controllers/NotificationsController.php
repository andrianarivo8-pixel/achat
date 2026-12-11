<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

class NotificationsController extends BaseController
{
    private function uid(): int { return (int)(service('auth')->utilisateur()['id']??0); }
    public function index(): string { return view('notifications/index',['title'=>'Notifications','notifications'=>service('notifications')->liste($this->uid())]); }
    public function lire(int $id): RedirectResponse { service('notifications')->lire($id,$this->uid()); return redirect()->back(); }
}
