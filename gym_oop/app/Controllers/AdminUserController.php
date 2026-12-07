<?php
// ============================================================
//  GymPulse OOP — AdminUserController
// ============================================================

namespace App\Controllers;

use App\Core\Session;
use App\Models\UserModel;

class AdminUserController extends Controller
{
    private UserModel $users;

    public function __construct()
    {
        Session::start();
        $this->users = new UserModel();
    }

    public function index(): void
    {
        Session::requireAdmin();
        $this->render('admin/users', [
            'pageTitle'  => 'Users',
            'activePage' => 'users',
            'users'      => $this->users->getAll(),
        ]);
    }

    public function destroy(): void
    {
        Session::requireAdmin();
        $id = (int)$this->post('id');

        if ($id === (int)Session::get('user_id')) {
            Session::flash('error', 'You cannot delete your own account.');
        } else {
            $this->users->delete($id);
            Session::flash('success', 'User deleted.');
        }

        $this->redirect('admin/users.php');
    }
}
