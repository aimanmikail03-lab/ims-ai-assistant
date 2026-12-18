<?php
// ============================================================
// IMS v2 — Database (SQLite/PDO)  |  includes/db.php
// ============================================================
if (!defined('DB_PATH')) define('DB_PATH', __DIR__ . '/../database/ims.db');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dir = dirname(DB_PATH);
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        try {
            $pdo = new PDO('sqlite:' . DB_PATH);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $pdo->exec('PRAGMA foreign_keys = ON;');
            initDB($pdo);
        } catch (PDOException $e) {
            die('<div style="font-family:sans-serif;padding:2rem;color:#c00;"><h2>Database Error</h2><p>'.htmlspecialchars($e->getMessage()).'</p></div>');
        }
    }
    return $pdo;
}

function initDB(PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS courses (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            code TEXT NOT NULL UNIQUE, title TEXT NOT NULL,
            category TEXT NOT NULL DEFAULT 'ICT',
            duration INTEGER NOT NULL DEFAULT 1,
            duration_unit TEXT NOT NULL DEFAULT 'days',
            capacity INTEGER NOT NULL DEFAULT 30,
            fee REAL NOT NULL DEFAULT 0,
            venue TEXT DEFAULT '',
            academy TEXT DEFAULT 'ADGEA',
            month_year TEXT DEFAULT '',
            dates TEXT DEFAULT '',
            year INTEGER DEFAULT 0,
            total REAL DEFAULT 0,
            status TEXT NOT NULL DEFAULT 'Active',
            evaluation_type TEXT DEFAULT 'Competency',
            description TEXT,
            created_at TEXT DEFAULT (datetime('now','localtime'))
        );
        CREATE TABLE IF NOT EXISTS participants (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            ic_no TEXT NOT NULL UNIQUE, full_name TEXT NOT NULL,
            email TEXT, phone TEXT, organization TEXT, designation TEXT,
            sector TEXT DEFAULT 'Government', district TEXT,
            state TEXT DEFAULT 'Sarawak',
            created_at TEXT DEFAULT (datetime('now','localtime'))
        );
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            role TEXT NOT NULL DEFAULT 'participant',
            participant_id INTEGER,
            email TEXT,
            is_active INTEGER DEFAULT 1,
            created_at TEXT DEFAULT (datetime('now','localtime')),
            FOREIGN KEY (participant_id) REFERENCES participants(id) ON DELETE SET NULL
        );
        -- Add display_name + settings columns if missing (migration)
        CREATE TABLE IF NOT EXISTS _users_mig (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            role TEXT NOT NULL DEFAULT 'participant',
            participant_id INTEGER,
            email TEXT,
            display_name TEXT DEFAULT '',
            settings TEXT DEFAULT '{}',
            is_active INTEGER DEFAULT 1,
            created_at TEXT DEFAULT (datetime('now','localtime')),
            FOREIGN KEY (participant_id) REFERENCES participants(id) ON DELETE SET NULL
        );
        INSERT OR IGNORE INTO _users_mig SELECT id,username,password_hash,role,participant_id,email,'','{}',is_active,created_at FROM users;
        DROP TABLE IF EXISTS users;
        ALTER TABLE _users_mig RENAME TO users;
        CREATE TABLE IF NOT EXISTS registrations (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            reg_no TEXT NOT NULL UNIQUE,
            participant_id INTEGER NOT NULL,
            course_id INTEGER NOT NULL,
            intake_date TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT 'Registered',
            payment_status TEXT NOT NULL DEFAULT 'Pending',
            amount_paid REAL DEFAULT 0,
            notes TEXT,
            registered_at TEXT DEFAULT (datetime('now','localtime')),
            FOREIGN KEY (participant_id) REFERENCES participants(id) ON DELETE CASCADE,
            FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
        );
        CREATE TABLE IF NOT EXISTS upcoming_intakes (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            course_id INTEGER NOT NULL,
            intake_date TEXT NOT NULL,
            created_at TEXT DEFAULT (datetime('now','localtime')),
            FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
        );
        CREATE TABLE IF NOT EXISTS archived_intakes (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            course_id INTEGER NOT NULL,
            intake_date TEXT NOT NULL,
            created_at TEXT DEFAULT (datetime('now','localtime')),
            FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
            UNIQUE(course_id, intake_date)
        );
        CREATE TABLE IF NOT EXISTS enrolments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            registration_id INTEGER NOT NULL UNIQUE,
            enrolled_at TEXT DEFAULT (datetime('now','localtime')),
            attendance_pct REAL DEFAULT 0,
            score REAL DEFAULT 0,
            result TEXT DEFAULT 'Pending',
            cert_issued INTEGER DEFAULT 0,
            cert_no TEXT,
            license_no TEXT DEFAULT '',
            competency_level TEXT DEFAULT '',
            license_expiry TEXT DEFAULT '',
            FOREIGN KEY (registration_id) REFERENCES registrations(id) ON DELETE CASCADE
        );
        CREATE TABLE IF NOT EXISTS cert_templates (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL DEFAULT 'Default Template',
            bg_color TEXT DEFAULT '#FFFFFF',
            border_color TEXT DEFAULT '#E85D04',
            header_color TEXT DEFAULT '#1A1F3C',
            title_text TEXT DEFAULT 'CERTIFICATE OF COMPLETION',
            body_text TEXT DEFAULT 'This is to certify that',
            footer_text TEXT DEFAULT 'CENTEXS — Centre for Technology Excellence Sarawak',
            show_logo INTEGER DEFAULT 1,
            show_signature INTEGER DEFAULT 1,
            sig_name TEXT DEFAULT 'Director, CENTEXS',
            font_style TEXT DEFAULT 'serif',
            updated_at TEXT DEFAULT (datetime('now','localtime'))
        );
        CREATE TABLE IF NOT EXISTS evaluations (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            participant_id INTEGER NOT NULL,
            course_id INTEGER NOT NULL,
            registration_id INTEGER,
            q1 INTEGER, q2 INTEGER, q3 INTEGER, q4 INTEGER, q5 INTEGER,
            q6 INTEGER, q7 INTEGER, q8 INTEGER,
            overall_rating INTEGER,
            comments TEXT,
            suggestions TEXT,
            submitted_at TEXT DEFAULT (datetime('now','localtime')),
            FOREIGN KEY (participant_id) REFERENCES participants(id),
            FOREIGN KEY (course_id) REFERENCES courses(id)
        );
        CREATE TABLE IF NOT EXISTS activity_log (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            action TEXT NOT NULL, table_name TEXT, record_id INTEGER,
            details TEXT, user_id INTEGER,
            logged_at TEXT DEFAULT (datetime('now','localtime'))
        );
        CREATE TABLE IF NOT EXISTS notifications (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            participant_id INTEGER NOT NULL,
            subject TEXT NOT NULL,
            body TEXT NOT NULL,
            sent_at TEXT DEFAULT (datetime('now','localtime')),
            status TEXT DEFAULT 'sent',
            FOREIGN KEY (participant_id) REFERENCES participants(id)
        );
    ");

    // Drop redundant adgea_records table if still present
    $pdo->exec("DROP TABLE IF EXISTS adgea_records");

    // Migrate: add ADGEA columns to courses if missing
    $cols = $pdo->query("PRAGMA table_info(courses)")->fetchAll(PDO::FETCH_COLUMN, 1);
    $addCols = ['venue'=>'TEXT DEFAULT ""', 'academy'=>"TEXT DEFAULT 'ADGEA'", 'month_year'=>'TEXT DEFAULT ""', 'dates'=>'TEXT DEFAULT ""', 'total'=>'REAL DEFAULT 0', 'year'=>'INTEGER DEFAULT 0', 'evaluation_type'=>"TEXT DEFAULT 'Competency'"];
    foreach ($addCols as $col => $def) {
        if (!in_array($col, $cols)) {
            $pdo->exec("ALTER TABLE courses ADD COLUMN $col $def");
        }
    }

    // Migrate: add Chargeman license columns to enrolments if missing
    $ecols = $pdo->query("PRAGMA table_info(enrolments)")->fetchAll(PDO::FETCH_COLUMN, 1);
    $addECols = ['license_no'=>'TEXT DEFAULT ""', 'competency_level'=>'TEXT DEFAULT ""', 'license_expiry'=>'TEXT DEFAULT ""'];
    foreach ($addECols as $col => $def) {
        if (!in_array($col, $ecols)) {
            $pdo->exec("ALTER TABLE enrolments ADD COLUMN $col $def");
        }
    }

    $count = $pdo->query('SELECT COUNT(*) FROM courses')->fetchColumn();
    if ($count == 0) seedSampleData($pdo);

    // Seed default cert template
    $ct = $pdo->query('SELECT COUNT(*) FROM cert_templates')->fetchColumn();
    if ($ct == 0) {
        $pdo->exec("INSERT INTO cert_templates (name) VALUES ('CENTEXS Default')");
    }

    // Seed admin user
    $adminExists = $pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
    if ($adminExists == 0) {
        $defaultPw = 'CentexsAdmin!2026';
        $hash = password_hash($defaultPw, PASSWORD_DEFAULT);
        $pdo->prepare("INSERT INTO users (username,password_hash,role,email,display_name) VALUES ('admin',?,'admin','admin@centexs.gov.my','Admin')")->execute([$hash]);
        error_log("IMS: Admin user created with default password: $defaultPw");
    }
}

function seedSampleData(PDO $pdo): void {
    $adgeaCourses = [
        ['ADGEA-001','Introduction To Telecommunication Infrastructure','CENTEXS Kuching','November 2018','ADGEA',1,'days',9,100,'26 November 2018',2018,900],
        ['ADGEA-002','Introduction To Telecommunication Infrastructure','CENTEXS Kuching','November 2018','ADGEA',1,'days',16,100,'29 November 2018',2018,1600],
        ['ADGEA-003','Wireless Base Station And Antenna Subsystem Training','CENTEXS Kuching','November 2018','ADGEA',2,'days',9,200,'27-28 November 2018',2018,1800],
        ['ADGEA-004','Fiber Optic Splicing','CENTEXS Kuching','November 2018','ADGEA',1,'days',9,150,'29 November 2018',2018,1350],
        ['ADGEA-005','Fiber Optic Splicing','CENTEXS Kuching','December 2018','ADGEA',1,'days',16,150,'7 December 2018',2018,2400],
        ['ADGEA-006','FTTX OSP Hardware Installation','CENTEXS Kuching','December 2018','ADGEA',2,'days',7,150,'29-30 December 2018',2018,1050],
    ];
    $s=$pdo->prepare("INSERT INTO courses (code,title,venue,month_year,academy,duration,duration_unit,capacity,fee,dates,year,total,category,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,'ADGEA','Active')");
    foreach($adgeaCourses as $c) $s->execute($c);

    $participants = [
        ['901201-13-1234','Ahmad Faizal bin Mohd Nor','faizal@jke.gov.my','0198765432','JKE Sarawak','Engineer','Government','Kuching'],
        ['880512-13-5678','Siti Norzaharah binti Razali','siti@mcmc.gov.my','0167654321','MCMC','Executive','Government','Kuching'],
        ['950303-13-9012','Bong Wei Liang','bong@sarawaknet.com','0138765432','SarawakNet','IT Executive','Private','Kuching'],
        ['870720-13-3456','Dayang Mastura binti Abang Ali','mastura@sarawak.gov.my','0197654321','MAMPU Sarawak','Senior Officer','Government','Kuching'],
        ['920614-13-7890','Patrick Ling Siong Hwa','patrick@lining.com.my','0118765432','Lining Trading','Manager','Private','Miri'],
        ['961105-13-2345','Nurul Ain binti Mohamad','ain@tabunghaji.gov.my','0157654321','Tabung Haji','Officer','Government','Sibu'],
    ];
    $s=$pdo->prepare("INSERT INTO participants (ic_no,full_name,email,phone,organization,designation,sector,district) VALUES (?,?,?,?,?,?,?,?)");
    foreach($participants as $p) $s->execute($p);

    foreach($participants as $i => $p) {
        $pid = $i + 1;
        $uname = strtolower(explode(' ',$p[1])[0]).$pid;
        $hash  = password_hash('pass'.$pid.'23', PASSWORD_DEFAULT);
        try {
            $pdo->prepare("INSERT INTO users (username,password_hash,role,participant_id,email,display_name) VALUES (?,?,'participant',?,?,?)")
                ->execute([$uname,$hash,$pid,$p[2],$p[1]]);
        } catch(Exception $e){}
    }

    $regs = [
        ['REG-2025-001',1,1,'2025-03-10','Confirmed','Paid',0],
        ['REG-2025-002',2,2,'2025-03-10','Confirmed','Paid',150],
        ['REG-2025-003',3,3,'2025-04-07','Confirmed','Paid',200],
    ];
    $s=$pdo->prepare("INSERT INTO registrations (reg_no,participant_id,course_id,intake_date,status,payment_status,amount_paid) VALUES (?,?,?,?,?,?,?)");
    foreach($regs as $r) $s->execute($r);

    $enrolments=[[1,95,82,'Pass',1,'CERT-2025-001'],[2,100,78,'Pass',1,'CERT-2025-002'],
                 [3,88,91,'Pass',1,'CERT-2025-003']];
    $s=$pdo->prepare("INSERT INTO enrolments (registration_id,attendance_pct,score,result,cert_issued,cert_no) VALUES (?,?,?,?,?,?)");
    foreach($enrolments as $e) $s->execute($e);
}

function logActivity(string $action, string $table='', int $id=0, string $details='', int $userId=0): void {
    $pdo=getDB();
    $pdo->prepare("INSERT INTO activity_log (action,table_name,record_id,details,user_id) VALUES (?,?,?,?,?)")
        ->execute([$action,$table,$id,$details,$userId]);
}
