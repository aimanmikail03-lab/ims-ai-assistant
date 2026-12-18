<?php
// ============================================================
// Auth Controller
// ============================================================

class AuthController {
    public function login() {
        if (!empty($_SESSION['user_id'])) {
            if (($_SESSION['user_role'] ?? '') === 'admin') {
                header('Location: /ims/index.php');
            } else {
                header('Location: /ims/public/courses.php');
            }
            exit;
        }

        $error = '';
        $next  = htmlspecialchars($_GET['next'] ?? '');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrfValidate();

            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';

            if ($username && $password) {
                if (!rateLimit('login_' . $username, 5, 300)) {
                    $error = 'Too many login attempts. Please wait 5 minutes before trying again.';
                } else {
                    $db = getDB();
                    $stmt = $db->prepare("SELECT * FROM users WHERE username=? AND is_active=1 LIMIT 1");
                    $stmt->execute([$username]);
                    $user = $stmt->fetch();

                    if ($user && password_verify($password, $user['password_hash'])) {
                        session_regenerate_id(true);
                        rateLimitReset('login_' . $username);

                        $_SESSION['user_id']        = $user['id'];
                        $_SESSION['user_role']      = $user['role'];
                        $_SESSION['username']       = $user['username'];
                        $_SESSION['participant_id'] = $user['participant_id'] ?? 0;

                        if ($user['participant_id']) {
                            $p = $db->prepare("SELECT full_name FROM participants WHERE id=?");
                            $p->execute([$user['participant_id']]);
                            $_SESSION['display_name'] = $p->fetchColumn() ?: ($user['display_name'] ?? $username);
                        } else {
                            $_SESSION['display_name'] = $user['display_name'] ?? ($user['username'] ?? 'Admin');
                        }

                        logActivity('LOGIN', 'users', $user['id'], $user['role']);

                        if ($user['role'] === 'admin') {
                            header('Location: /ims/index.php');
                        } else {
                            header('Location: /ims/public/courses.php');
                        }
                        exit;
                    } else {
                        $error = 'Invalid username or password. Please try again.';
                    }
                }
            } else {
                $error = 'Please enter both username and password.';
            }
        }

        // Render the view
        require IMS_ROOT . '/views/login.view.php';
    }
}
