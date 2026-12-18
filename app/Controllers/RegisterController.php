<?php
// ============================================================
// Register Controller
// ============================================================

class RegisterController {
    public function index() {
        if (!empty($_SESSION['user_id'])) {
            header('Location: /ims/portal/dashboard.php');
            exit;
        }

        $error = ''; 
        $success = false;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrfValidate();
            if (!rateLimit('register', 3, 600)) {
                $error = 'Too many registration attempts. Please wait 10 minutes.';
            } else {
                $db       = getDB();
                $ic       = trim($_POST['ic_no'] ?? '');
                $name     = trim($_POST['full_name'] ?? '');
                $email    = trim($_POST['email'] ?? '');
                $phone    = trim($_POST['phone'] ?? '');
                $org      = trim($_POST['organization'] ?? '');
                $desig    = trim($_POST['designation'] ?? '');
                $sector   = validateEnum($_POST['sector'] ?? '', ['Government','Private','GLC','NGO','Individual'], 'Government');
                $district = validateEnum($_POST['district'] ?? '', ['','Kuching','Samarahan','Sri Aman','Betong','Sarikei','Sibu','Mukah','Kapit','Bintulu','Miri','Limbang','Lawas'], '');
                $username = strtolower(trim($_POST['username'] ?? ''));
                $password = $_POST['password'] ?? '';
                $confirm  = $_POST['confirm_password'] ?? '';

                if (!$ic || !$name || !$email || !$username || !$password) {
                    $error = 'Please fill in all required fields.';
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $error = 'Please enter a valid email address.';
                } elseif (strlen($password) < 8) {
                    $error = 'Password must be at least 8 characters.';
                } elseif (!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password)) {
                    $error = 'Password must contain at least one uppercase letter, one lowercase letter, and one digit.';
                } elseif ($password !== $confirm) {
                    $error = 'Passwords do not match.';
                } elseif (!preg_match('/^\d{6}-\d{2}-\d{4}$/', $ic)) {
                    $error = 'IC number format: YYMMDD-SS-NNNN (e.g. 901201-13-1234).';
                } else {
                    $dupIC = $db->prepare("SELECT COUNT(*) FROM participants WHERE ic_no=?");
                    $dupIC->execute([$ic]); $dupIC = $dupIC->fetchColumn();
                    $dupUn = $db->prepare("SELECT COUNT(*) FROM users WHERE username=?");
                    $dupUn->execute([$username]); $dupUn = $dupUn->fetchColumn();

                    if ($dupIC) {
                        $error = 'This IC number is already registered. Please log in or contact CENTEXS.';
                    } elseif ($dupUn) {
                        $error = 'Username already taken. Please choose another.';
                    } else {
                        try {
                            $db->beginTransaction();

                            $db->prepare("INSERT INTO participants (ic_no,full_name,email,phone,organization,designation,sector,district) VALUES (?,?,?,?,?,?,?,?)")
                               ->execute([$ic,$name,$email,$phone,$org,$desig,$sector,$district]);
                            $pid = $db->lastInsertId();

                            $hash = password_hash($password, PASSWORD_DEFAULT);
                            $db->prepare("INSERT INTO users (username,password_hash,role,participant_id,email,display_name) VALUES (?,?,?,?,?,?)")
                               ->execute([$username, $hash, 'participant', $pid, $email, $name]);

                            $db->commit();

                            require_once IMS_ROOT . '/includes/mailer.php';
                            mailWelcome(['full_name'=>$name,'email'=>$email], $username, '(your chosen password)');

                            logActivity('SELF_REGISTER','participants',$pid,$name);
                            $success = true;
                        } catch (Exception $e) {
                            $db->rollBack();
                            error_log('IMS registration error: ' . $e->getMessage());
                            $error = 'Registration failed. Please try again later.';
                        }
                    }
                }
            }
        }

        // Render the view
        require IMS_ROOT . '/views/register.view.php';
    }
}
