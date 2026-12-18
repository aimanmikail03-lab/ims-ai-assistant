<?php
// ============================================================
// IMS v2 — Participant Portal Header  |  includes/portal_header.php
// ============================================================
if (!defined('IMS_ROOT')) define('IMS_ROOT', dirname(__DIR__));
require_once IMS_ROOT . '/includes/security.php';
require_once IMS_ROOT . '/includes/db.php';
require_once IMS_ROOT . '/includes/auth.php';
requireParticipant();
sendSecurityHeaders();

$currentPage    = basename($_SERVER['PHP_SELF'], '.php');
$db             = getDB();
$displayName    = $_SESSION['display_name'] ?? 'Participant';
$participantId  = currentParticipantId();
$initials       = strtoupper(substr($displayName, 0, 1));

// Unread notifications count
$notifCount = $db->prepare("SELECT COUNT(*) FROM notifications WHERE participant_id=?");
$notifCount->execute([$participantId]);
$notifCount = $notifCount->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'Portal') ?> — CENTEXS ITOP</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script>(function(){var t=localStorage.getItem('ims_theme');if(t==='dark'){document.documentElement.setAttribute('data-theme','dark')}else if(t==='system'){if(window.matchMedia('(prefers-color-scheme:dark)').matches){document.documentElement.setAttribute('data-theme','dark')}}})();</script>
    <style>
        :root{
            --orange:#E85D04;--orange-light:#FF7A20;--orange-dim:rgba(232,93,4,0.10);
            --navy:#1A1F3C;--navy-mid:#252B4A;--navy-light:#4A5080;--bg:#F0F2F8;--surface:#FFFFFF;--surface2:#F7F8FC;
            --border:#E4E8F0;--text:#1A1F3C;--text-muted:#6B7280;--text-light:#9CA3AF;
            --green:#10B981;--green-dim:rgba(16,185,129,0.12);
            --red:#EF4444;--red-dim:rgba(239,68,68,0.12);
            --blue:#3B82F6;--blue-dim:rgba(59,130,246,0.12);
            --yellow:#F59E0B;--yellow-dim:rgba(245,158,11,0.12);
            --purple:#8B5CF6;--purple-dim:rgba(139,92,246,0.12);
            --sidebar-w:240px;--header-h:64px;
            --radius:10px;--radius-lg:16px;--radius-xl:20px;
            --shadow:0 1px 3px rgba(0,0,0,0.08);--shadow-md:0 4px 16px rgba(0,0,0,0.10);--shadow-lg:0 8px 32px rgba(0,0,0,0.12);
            --transition:0.25s cubic-bezier(.4,0,.2,1);
            --gradient-hero:linear-gradient(135deg,#1A1F3C 0%,#2D2A6E 50%,#E85D04 100%);
            --gradient-card:linear-gradient(135deg,var(--orange),var(--orange-light));
            --gradient-green:linear-gradient(135deg,#059669,#10B981);
            --gradient-blue:linear-gradient(135deg,#2563EB,#3B82F6);
            --gradient-purple:linear-gradient(135deg,#7C3AED,#8B5CF6);
        }
        *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
        html,body{height:100%}
        body{font-family:'Inter',sans-serif;background:var(--bg);color:var(--text);font-size:14px;line-height:1.6}
        a{text-decoration:none;color:inherit}
        button{cursor:pointer;border:none;background:none;font-family:inherit}
        input,select,textarea{font-family:inherit;color:inherit}
        table{border-collapse:collapse;width:100%}

        /* Layout */
        .layout{display:flex;min-height:100vh}

        /* Sidebar */
        .sidebar{width:var(--sidebar-w);background:var(--navy);display:flex;flex-direction:column;position:fixed;top:0;left:0;height:100vh;z-index:100;overflow:hidden;transition:width .35s ease}
        .sidebar.closed{width:70px}
        .sidebar.open{width:var(--sidebar-w)}
        .sidebar.closed .sidebar-brand{justify-content:center;padding:20px 0 16px;gap:0}
        .sidebar.closed .brand-name,.sidebar.closed .brand-sub,.sidebar.closed .nav-section-label,.sidebar.closed .closebtn{display:none}
        .sidebar.closed .nav-item{justify-content:center;padding:12px 0;gap:0}
        .sidebar.closed .sidebar-nav{flex:1;overflow-y:auto;display:flex;flex-direction:column;gap:14px}
        .sidebar.closed .nav-text{display:none}
        .sidebar.closed .nav-badge{display:none}
        .sidebar.closed .profile-card,.sidebar.closed .profile-card>*{display:none}
        .sidebar.closed .btn-logout{justify-content:center;padding:6px 0}
        .sidebar.closed .sidebar-profile{padding:12px 0;display:flex;justify-content:center}
        .sidebar-brand{display:flex;align-items:center;gap:12px;padding:20px 18px 16px;border-bottom:1px solid rgba(255,255,255,0.08)}
        .brand-logo{width:38px;height:38px;background:var(--orange);border-radius:9px;display:flex;align-items:center;justify-content:center;font-weight:700;color:#fff;font-size:15px;flex-shrink:0}
        .brand-name{font-weight:700;color:#fff;font-size:14px;line-height:1.2;white-space:nowrap}
        .brand-sub{font-size:10px;color:rgba(255,255,255,.4);text-transform:uppercase;letter-spacing:.07em;white-space:nowrap}
        .sidebar-nav{flex:1;overflow-y:auto;padding:10px 0;scrollbar-width:none;-ms-overflow-style:none}
        .sidebar-nav::-webkit-scrollbar{display:none}
        .nav-section-label{font-size:10px;font-weight:600;text-transform:uppercase;letter-spacing:.1em;color:rgba(255,255,255,.3);padding:10px 18px 4px;white-space:nowrap}
        .nav-item{display:flex;align-items:center;gap:11px;padding:9px 18px;color:rgba(255,255,255,.65);font-size:13px;font-weight:500;position:relative;transition:background var(--transition),color var(--transition);white-space:nowrap}
        .nav-item:hover{background:rgba(255,255,255,.06);color:#fff}
        .nav-item.active{background:var(--orange-dim);color:#FF7A20}
        .nav-item.active::before{content:'';position:absolute;left:0;top:8px;bottom:8px;width:3px;background:var(--orange);border-radius:0 3px 3px 0}
        .nav-icon{width:17px;text-align:center;font-size:14px;flex-shrink:0}
        .nav-badge{margin-left:auto;background:var(--orange);color:#fff;font-size:10px;font-weight:700;padding:2px 6px;border-radius:20px}
        .sidebar-profile{padding:12px 18px;border-top:1px solid rgba(255,255,255,.08)}
        .profile-card{display:flex;align-items:center;gap:10px;padding:10px 12px;background:rgba(255,255,255,.06);border-radius:10px;margin-bottom:8px}
        .profile-avatar{width:36px;height:36px;background:var(--orange);border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;color:#fff;font-size:14px;flex-shrink:0}
        .profile-name{font-size:12px;font-weight:600;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .profile-role{font-size:10px;color:rgba(255,255,255,.4)}
        .btn-logout{font-size:12px;color:rgba(255,255,255,.45);padding:6px 10px;border-radius:8px;transition:all var(--transition);display:flex;align-items:center;gap:6px;width:100%}
        .btn-logout:hover{background:rgba(239,68,68,.15);color:#FC8181}

        /* Main */
        .main{margin-left:var(--sidebar-w);flex:1;display:flex;flex-direction:column;min-height:100vh;transition:margin-left .35s ease}
        .main.sidebar-closed{margin-left:70px}
        .sidebar-overlay{position:fixed;inset:0;background:rgba(0,0,0,0.4);opacity:0;visibility:hidden;transition:opacity .5s ease;z-index:90}
        .sidebar-overlay.active{opacity:1;visibility:visible}
        @media (max-width:768px){
            .sidebar{width:var(--sidebar-w)!important;transition:transform .4s ease;transform:translateX(-100%)}
            .sidebar.closed{transform:translateX(-100%)}
            .sidebar.open{transform:translateX(0)}
            .sidebar.closed .sidebar-brand,.sidebar.closed .nav-item,.sidebar.closed .btn-logout{justify-content:flex-start}
            .sidebar.closed .sidebar-brand{padding:20px 18px 16px;gap:12px}
            .sidebar.closed .nav-item{padding:9px 18px;gap:11px}
            .sidebar.closed .btn-logout{padding:6px 10px}
            .sidebar.closed .sidebar-nav{gap:0}
            .sidebar.closed .brand-name,.sidebar.closed .brand-sub,.sidebar.closed .nav-text,.sidebar.closed .nav-section-label,.sidebar.closed .closebtn,.sidebar.closed .nav-badge{display:block}
            .sidebar.closed .nav-badge{display:inline-block}
            .sidebar.closed .profile-card,.sidebar.closed .profile-card>*{display:flex}
            .sidebar.closed .sidebar-profile{padding:12px 18px;display:block}
            .main,.main.sidebar-closed{margin-left:0}
        }
        .sidebar-open-btn{width:42px;height:42px;border-radius:12px;border:1px solid var(--border);background:var(--surface2);color:var(--navy);display:flex;align-items:center;justify-content:center;margin-right:14px;transition:all var(--transition)}
        .sidebar-open-btn:hover{background:var(--border);color:var(--orange);border-color:var(--orange)}
        .closebtn{position:absolute;top:16px;right:18px;font-size:32px;color:#fff;background:transparent;border:none;cursor:pointer;line-height:1}
        .topbar{height:var(--header-h);background:var(--surface);border-bottom:1px solid var(--border);display:flex;align-items:center;padding:0 24px;gap:14px;position:sticky;top:0;z-index:50}
        .topbar-title{font-size:16px;font-weight:700;color:var(--navy);flex:1}
        .topbar-actions{display:flex;align-items:center;gap:10px}
        .notif-btn{width:36px;height:36px;border-radius:10px;background:var(--surface2);border:1px solid var(--border);display:flex;align-items:center;justify-content:center;color:var(--text-muted);position:relative;transition:all var(--transition)}
        .notif-btn:hover{border-color:var(--orange);color:var(--orange)}
        .notif-dot{position:absolute;top:6px;right:6px;width:8px;height:8px;background:var(--orange);border-radius:50%;border:2px solid var(--surface)}
        .page-content{padding:24px;flex:1}
        .page-header{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-bottom:22px}
        .page-header-left h1{font-size:20px;font-weight:700;color:var(--navy)}
        .page-header-left p{font-size:13px;color:var(--text-muted);margin-top:2px}
        .breadcrumb{display:flex;align-items:center;gap:8px;margin-bottom:10px;font-size:12px;color:var(--text-light);padding:6px 12px;background:var(--surface2);border:1px solid var(--border);border-radius:8px;width:fit-content}
        .breadcrumb a{color:var(--orange);font-weight:600;text-decoration:none;transition:color var(--transition)}
        .breadcrumb a:hover{color:var(--orange-light)}
        .breadcrumb .sep{color:var(--text-light);font-size:10px}

        /* Cards */
        .card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-lg);box-shadow:var(--shadow);transition:box-shadow var(--transition),transform var(--transition)}
        .card:hover{box-shadow:var(--shadow-md)}
        .card-header{padding:16px 20px 12px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between}
        .card-title{font-size:14px;font-weight:700;color:var(--navy);display:flex;align-items:center;gap:8px}
        .card-title i{color:var(--orange)}
        .card-body{padding:20px}

        /* Badges */
        .badge{display:inline-flex;align-items:center;gap:4px;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:600}
        .badge-green{background:var(--green-dim);color:#059669}
        .badge-red{background:var(--red-dim);color:#DC2626}
        .badge-orange{background:var(--orange-dim);color:var(--orange)}
        .badge-blue{background:var(--blue-dim);color:#2563EB}
        .badge-yellow{background:var(--yellow-dim);color:#B45309}
        .badge-gray{background:#F3F4F6;color:#6B7280}

        /* Buttons */
        .btn{display:inline-flex;align-items:center;gap:7px;padding:8px 16px;border-radius:var(--radius);font-size:13px;font-weight:600;transition:all var(--transition);cursor:pointer}
        .btn-primary{background:var(--orange);color:#fff;border:none}
        .btn-primary:hover{background:var(--orange-light);transform:translateY(-1px);box-shadow:0 4px 12px rgba(232,93,4,0.35)}
        .btn-secondary{background:var(--surface2);color:var(--navy);border:1px solid var(--border)}
        .btn-secondary:hover{background:var(--border)}
        .btn-success{background:var(--green);color:#fff;border:none}
        .btn-success:hover{opacity:.9;transform:translateY(-1px)}
        .btn-sm{padding:5px 11px;font-size:12px}
        .btn-icon{width:32px;height:32px;padding:0;justify-content:center;border-radius:8px}

        /* Forms */
        .form-group{display:flex;flex-direction:column;gap:6px;margin-bottom:14px}
        .form-group label{font-size:12px;font-weight:600;color:var(--navy)}
        .form-group label .req{color:var(--red);margin-left:2px}
        .form-control{padding:9px 12px;border:1.5px solid var(--border);border-radius:var(--radius);font-size:13px;color:var(--text);background:var(--surface);transition:border-color var(--transition);width:100%}
        .form-control:focus{outline:none;border-color:var(--orange);box-shadow:0 0 0 3px var(--orange-dim)}
        select.form-control{appearance:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='%236B7280' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14L2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 10px center;padding-right:30px}
        .form-hint{font-size:11px;color:var(--text-light)}
        .form-grid-2{display:grid;grid-template-columns:1fr 1fr;gap:14px}

        /* Alerts */
        .alert{padding:12px 16px;border-radius:var(--radius);font-size:13px;font-weight:500;margin-bottom:16px;display:flex;align-items:center;gap:10px}
        .alert-success{background:var(--green-dim);color:#065F46;border:1px solid #A7F3D0}
        .alert-error{background:var(--red-dim);color:#991B1B;border:1px solid #FECACA}
        .alert-info{background:var(--blue-dim);color:#1E40AF;border:1px solid #BFDBFE}

        /* ===== MODERN DASHBOARD STYLES ===== */

        /* Hero section */
        .dash-hero{background:linear-gradient(135deg,#1A1F3C 0%,#252B4A 100%);border:1px solid rgba(255,255,255,0.06);border-radius:var(--radius-xl);padding:32px 36px;margin-bottom:28px;position:relative;overflow:hidden;box-shadow:var(--shadow-lg);animation:fadeDown .6s ease}
        .dash-hero::before{content:'';position:absolute;top:-90px;right:-70px;width:420px;height:420px;background:radial-gradient(circle,rgba(232,93,4,0.20) 0%,transparent 70%);pointer-events:none}
        .dash-hero::after{content:none}
        .hero-greeting{font-size:24px;font-weight:700;color:#fff;position:relative;z-index:1}
        .hero-greeting span{color:#fff}
        .hero-sub{font-size:13px;color:rgba(255,255,255,0.7);margin-top:4px;position:relative;z-index:1}
        .hero-badge{display:inline-flex;align-items:center;gap:6px;padding:4px 12px;background:rgba(255,255,255,0.12);backdrop-filter:blur(6px);border:1px solid rgba(255,255,255,0.15);border-radius:20px;font-size:11px;font-weight:600;color:rgba(255,255,255,0.9);margin-top:10px;position:relative;z-index:1}

        /* Hero stats row */
        .hero-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-top:22px;position:relative;z-index:1}
        .hero-stat-card{background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.10);border-radius:var(--radius-lg);padding:16px 18px;display:flex;align-items:center;gap:14px;transition:all var(--transition)}
        .hero-stat-card:hover{background:rgba(255,255,255,0.11)}
        .hero-stat-icon{width:42px;height:42px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:17px;flex-shrink:0}
        .hero-stat-icon.glass-orange,.hero-stat-icon.glass-green,.hero-stat-icon.glass-blue,.hero-stat-icon.glass-purple{background:rgba(232,93,4,0.18);color:#FF9A56}
        .hero-stat-body{min-width:0}
        .hero-stat-value{font-size:22px;font-weight:800;color:#fff;line-height:1;letter-spacing:-0.5px}
        .hero-stat-label{font-size:11px;color:rgba(255,255,255,0.6);margin-top:2px;font-weight:500}

        /* Section title */
        .section-title{font-size:17px;font-weight:700;color:var(--navy);display:flex;align-items:center;gap:10px;margin-bottom:16px}
        .section-title i{color:var(--orange)}
        .section-title .title-line{flex:1;height:2px;background:linear-gradient(90deg,var(--orange),transparent);border-radius:2px;margin-left:8px}

        /* Top courses grid */
        .top-courses-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:28px;animation:fadeUp .6s ease}
        .course-trend-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-lg);overflow:hidden;transition:all var(--transition);position:relative}
        .course-trend-card:hover{transform:translateY(-4px);box-shadow:var(--shadow-lg);border-color:var(--orange)}
        .course-trend-img{position:relative;aspect-ratio:16/9;overflow:hidden;background:#1a1d27}
        .course-trend-img img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .6s cubic-bezier(.4,0,.2,1)}
        .course-trend-card:hover .course-trend-img img{transform:scale(1.05)}
        .course-trend-top{padding:16px 18px 10px;display:flex;align-items:flex-start;justify-content:space-between}
        .course-trend-cat{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;padding:3px 8px;border-radius:6px;background:var(--orange-dim);color:var(--orange)}
        .course-trend-rank{font-size:10px;font-weight:700;color:var(--text-light);background:var(--surface2);padding:3px 8px;border-radius:6px}
        .course-trend-body{padding:0 18px 14px}
        .course-trend-title{font-size:13px;font-weight:700;color:var(--navy);margin-bottom:4px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
        .course-trend-code{font-size:11px;color:var(--text-muted);margin-bottom:8px}
        .course-trend-meta{display:flex;gap:14px;font-size:11px;color:var(--text-muted)}
        .course-trend-meta i{width:14px;color:var(--orange)}
        .course-trend-footer{padding:12px 18px;border-top:1px solid var(--border);display:flex;align-items:center;justify-content:space-between}
        .course-trend-reg{font-size:11px;color:var(--text-muted)}
        .course-trend-reg strong{color:var(--navy);font-weight:700}
        .course-trend-btn{font-size:12px;font-weight:600;color:var(--orange);transition:all var(--transition);display:flex;align-items:center;gap:4px}
        .course-trend-btn:hover{gap:8px}

        /* Dashboard main grid */
        .dash-grid{display:grid;grid-template-columns:1fr 340px;gap:24px;animation:fadeUp .8s ease}

        /* Recent courses section (prominent) */
        .recent-section{animation:fadeUp .8s ease}
        .recent-section-header{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:18px}
        .recent-section-title{display:flex;align-items:center;gap:12px}
        .recent-section-title i{font-size:22px;color:var(--orange);background:var(--orange-dim);width:42px;height:42px;border-radius:12px;display:flex;align-items:center;justify-content:center}
        .recent-section-title h2{font-size:20px;font-weight:700;color:var(--navy)}
        .recent-count{background:var(--orange);color:#fff;font-size:12px;font-weight:700;padding:2px 10px;border-radius:20px;min-width:26px;text-align:center}
        .recent-cards{display:flex;flex-direction:column;gap:14px}
        .recent-card{display:flex;background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-lg);overflow:hidden;transition:all var(--transition);box-shadow:var(--shadow)}
        .recent-card:hover{transform:translateY(-2px);box-shadow:var(--shadow-lg);border-color:var(--orange)}
        .recent-card-accent{width:6px;flex-shrink:0}
        .recent-card-accent.green{background:linear-gradient(180deg,#059669,#10B981)}
        .recent-card-accent.yellow{background:linear-gradient(180deg,#D97706,#F59E0B)}
        .recent-card-accent.blue{background:linear-gradient(180deg,#2563EB,#3B82F6)}
        .recent-card-body{flex:1;padding:18px 22px;min-width:0}
        .recent-card-top{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-bottom:10px}
        .recent-card-info{min-width:0;flex:1}
        .recent-card-code{font-size:15px;font-weight:700;color:var(--navy);display:block;line-height:1.3}
        .recent-card-title{font-size:13px;color:var(--text-muted);display:block;margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .recent-card-badges{display:flex;gap:8px;flex-shrink:0;flex-wrap:wrap;justify-content:flex-end}
        .recent-card-meta{display:flex;gap:20px;font-size:12px;color:var(--text-muted);margin-top:4px;flex-wrap:wrap}
        .recent-card-meta i{width:14px;color:var(--orange)}
        .recent-card-cert{font-size:12px;color:var(--green);font-weight:600;margin-top:8px;padding-top:8px;border-top:1px solid var(--border);display:flex;align-items:center;gap:6px}
        .recent-card-cert i{font-size:14px}

        /* Enhanced table */
        .dash-table-wrap{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-lg);overflow:hidden;box-shadow:var(--shadow);transition:box-shadow var(--transition)}
        .dash-table-wrap:hover{box-shadow:var(--shadow-md)}
        .dash-table-header{padding:16px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between}
        .dash-table-header h3{font-size:14px;font-weight:700;color:var(--navy);display:flex;align-items:center;gap:8px}
        .dash-table-header h3 i{color:var(--orange)}
        .dash-table{width:100%;font-size:13px}
        .dash-table thead th{background:var(--surface2);color:var(--text-muted);font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.06em;padding:10px 14px;text-align:left;border-bottom:1px solid var(--border);white-space:nowrap}
        .dash-table tbody tr{border-bottom:1px solid var(--border);transition:background var(--transition)}
        .dash-table tbody tr:last-child{border-bottom:none}
        .dash-table tbody tr:hover{background:var(--surface2)}
        .dash-table tbody td{padding:12px 14px;color:var(--text);vertical-align:middle}
        .course-cell .course-code{font-weight:600;color:var(--navy);display:block}
        .course-cell .course-title{font-size:12px;color:var(--text-muted);display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:180px}

        /* Right sidebar cards */
        .dash-sidebar{display:flex;flex-direction:column;gap:20px}
        .dash-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-lg);overflow:hidden;box-shadow:var(--shadow);transition:all var(--transition)}
        .dash-card:hover{box-shadow:var(--shadow-md)}
        .dash-card-header{padding:16px 20px 12px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between}
        .dash-card-header h3{font-size:14px;font-weight:700;color:var(--navy);display:flex;align-items:center;gap:8px}
        .dash-card-header h3 i{color:var(--orange)}
        .dash-card-body{padding:16px 20px}

        /* Upcoming list */
        .upcoming-item{display:flex;align-items:center;gap:12px;padding:12px 0;border-bottom:1px solid var(--border)}
        .upcoming-item:last-child{border-bottom:none}
        .upcoming-date{width:50px;height:50px;background:var(--orange-dim);border-radius:12px;display:flex;flex-direction:column;align-items:center;justify-content:center;flex-shrink:0;transition:all var(--transition)}
        .upcoming-item:hover .upcoming-date{background:rgba(232,93,4,0.2);transform:scale(1.05)}
        .upcoming-date .day{font-size:18px;font-weight:800;color:var(--orange);line-height:1}
        .upcoming-date .mon{font-size:9px;text-transform:uppercase;color:var(--orange);font-weight:700;letter-spacing:0.04em;margin-top:1px}
        .upcoming-info{min-width:0;flex:1}
        .upcoming-info .code{font-weight:600;font-size:13px;color:var(--navy)}
        .upcoming-info .title{font-size:12px;color:var(--text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}

        /* Quick actions */
        .quick-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px}
        .quick-item{display:flex;flex-direction:column;align-items:center;gap:7px;padding:14px 8px;background:var(--surface2);border:1px solid var(--border);border-radius:12px;text-align:center;transition:all var(--transition);font-size:12px;font-weight:600;color:var(--navy);text-decoration:none}
        .quick-item:hover{background:#fff;border-color:var(--orange);transform:translateY(-2px);box-shadow:0 4px 12px rgba(232,93,4,0.12)}
        .quick-item i{font-size:22px;transition:transform var(--transition)}
        .quick-item:hover i{transform:scale(1.15)}
        .quick-item .qi-orange{color:var(--orange)}
        .quick-item .qi-green{color:var(--green)}
        .quick-item .qi-blue{color:var(--blue)}
        .quick-item .qi-purple{color:var(--purple)}

        /* Pending eval card */
        .eval-card{border-left:4px solid var(--orange)}
        .eval-item{display:flex;align-items:center;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--border)}
        .eval-item:last-child{border-bottom:none}
        .eval-item .info .code{font-weight:600;font-size:13px;color:var(--navy)}
        .eval-item .info .title{font-size:12px;color:var(--text-muted)}

        /* Progress bar */
        .progress-track{width:100%;height:6px;background:#E5E7EB;border-radius:4px;overflow:hidden;margin-top:6px}
        .progress-fill{height:100%;border-radius:4px;transition:width 1.2s cubic-bezier(.4,0,.2,1);background:linear-gradient(90deg,var(--orange),var(--orange-light))}
        .progress-fill.green{background:linear-gradient(90deg,#059669,#10B981)}
        .progress-fill.blue{background:linear-gradient(90deg,#2563EB,#3B82F6)}

        /* Empty state */
        .empty-state{padding:40px 20px;text-align:center}
        .empty-state i{font-size:38px;color:var(--text-light);margin-bottom:10px;display:block}
        .empty-state h3{font-size:14px;font-weight:600;color:var(--navy);margin-bottom:4px}
        .empty-state p{font-size:12px;color:var(--text-muted)}

        /* Misc utilities */
        .d-flex{display:flex}.align-center{align-items:center}.gap-8{gap:8px}.gap-12{gap:12px}
        .fw-600{font-weight:600}.fw-700{font-weight:700}.fs-12{font-size:12px}.fs-13{font-size:13px}
        .text-muted{color:var(--text-muted)}.text-orange{color:var(--orange)}.mb-16{margin-bottom:16px}.mt-16{margin-top:16px}
        .truncate{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        #toast-container{position:fixed;bottom:20px;right:20px;z-index:9999;display:flex;flex-direction:column;gap:8px}
        .toast{background:var(--navy);color:#fff;padding:11px 16px;border-radius:var(--radius);font-size:13px;font-weight:500;box-shadow:var(--shadow-md);display:flex;align-items:center;gap:9px;animation:slideIn .2s ease;max-width:300px}
        .toast.success{border-left:4px solid var(--green)}.toast.error{border-left:4px solid var(--red)}

        /* Animations */
        @keyframes slideIn{from{transform:translateX(100%);opacity:0}to{transform:translateX(0);opacity:1}}
        @keyframes fadeDown{from{opacity:0;transform:translateY(-16px)}to{opacity:1;transform:translateY(0)}}
        @keyframes fadeUp{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:translateY(0)}}
        @keyframes pulse{0%,100%{opacity:1}50%{opacity:0.5}}
        @keyframes shimmer{0%{background-position:-200px 0}100%{background-position:calc(200px + 100%) 0}}
        @keyframes countUp{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}

        /* ── Scroll-reveal ──────────────────────────────── */
        .reveal-y { opacity:0; transform:translateY(36px); transition: all 0.75s cubic-bezier(.25,.46,.45,.94); }
        .reveal-y.revealed { opacity:1; transform:translateY(0); }
        .reveal-scale { opacity:0; transform:scale(0.94); transition: all 0.75s cubic-bezier(.25,.46,.45,.94); }
        .reveal-scale.revealed { opacity:1; transform:scale(1); }
        .reveal-left { opacity:0; transform:translateX(-36px); transition: all 0.75s cubic-bezier(.25,.46,.45,.94); }
        .reveal-left.revealed { opacity:1; transform:translateX(0); }
        .reveal-right { opacity:0; transform:translateX(36px); transition: all 0.75s cubic-bezier(.25,.46,.45,.94); }
        .reveal-right.revealed { opacity:1; transform:translateX(0); }
        .delay-1 { transition-delay: 0.1s; }
        .delay-2 { transition-delay: 0.2s; }
        .delay-3 { transition-delay: 0.3s; }
        .delay-4 { transition-delay: 0.4s; }

        /* ── Portal overlapping panel ────────────────────── */
        .portal-section-shell { position:relative; margin-top:0; z-index:1; }
        .portal-section-panel { background:transparent; border-radius:0; box-shadow:none; padding:0; }
        :root[data-theme="dark"]{--bg:#0f1117;--surface:#1a1d27;--surface2:#22263a;--border:#2d3248;--text:#e8edf5;--text-muted:#9ca3b8;--text-light:#6b728a;--navy:#e8edf5;--navy-mid:#c8cde0;--navy-light:#9ca3b8}
        [data-theme="dark"] .sidebar{background:#151929}
        [data-theme="dark"] .nav-section-label{color:rgba(255,255,255,.25)}
        [data-theme="dark"] .nav-item{color:rgba(255,255,255,.55)}
        [data-theme="dark"] .nav-item:hover{color:#fff;background:rgba(255,255,255,.06)}
        [data-theme="dark"] .sidebar-profile .profile-name{color:rgba(255,255,255,.7)}
        [data-theme="dark"] .sidebar-profile .profile-role{color:rgba(255,255,255,.35)}
        @media print{.sidebar,.topbar,.no-print{display:none!important}.main{margin-left:0!important}}
    </style>
</head>
<body>
<div class="layout">
<!-- SIDEBAR -->
<aside id="mySidenav" class="sidebar closed">
    <div class="sidebar-brand">
        <img src="/ims/public/assets/logo.png" alt="CENTEXS Logo" style="width:38px;height:auto;flex-shrink:0;object-fit:contain;filter:brightness(0) invert(1);">
        <div style="display:flex;flex-direction:column;justify-content:center;">
            <div class="brand-name">CENTEXS ITOP</div>
            <div class="brand-sub">Participant Portal</div>
        </div>
    </div>
    <button class="closebtn" type="button" onclick="closeNav()">&times;</button>
    <nav class="sidebar-nav">
        <div class="nav-section-label">My Account</div>
        <a href="/ims/portal/dashboard.php" class="nav-item <?= $currentPage==='dashboard'?'active':'' ?>">
            <i class="nav-icon fa fa-house"></i> <span class="nav-text">My Dashboard</span>
        </a>
        <a href="/ims/portal/my_courses.php" class="nav-item <?= $currentPage==='my_courses'?'active':'' ?>">
            <i class="nav-icon fa fa-graduation-cap"></i> <span class="nav-text">My Courses</span>
        </a>
        <a href="/ims/portal/certificate.php" class="nav-item <?= $currentPage==='certificate'?'active':'' ?>">
            <i class="nav-icon fa fa-certificate"></i> <span class="nav-text">My Certificates</span>
        </a>
        <a href="/ims/portal/evaluation.php" class="nav-item <?= $currentPage==='evaluation'?'active':'' ?>">
            <i class="nav-icon fa fa-star-half-stroke"></i> <span class="nav-text">Evaluation Forms</span>
        </a>

        <div class="nav-section-label" style="margin-top:8px">Account</div>
        <a href="/ims/portal/profile.php" class="nav-item <?= $currentPage==='profile'?'active':'' ?>">
            <i class="nav-icon fa fa-user-gear"></i> <span class="nav-text">My Profile</span>
        </a>
        <a href="/ims/portal/settings.php" class="nav-item <?= $currentPage==='settings'?'active':'' ?>">
            <i class="nav-icon fa fa-sliders"></i> <span class="nav-text">Settings</span>
        </a>

        <div class="nav-section-label" style="margin-top:8px">Courses</div>
        <a href="/ims/public/courses.php#courses" class="nav-item <?= $currentPage==='courses'?'active':'' ?>">
            <i class="nav-icon fa fa-list"></i> <span class="nav-text">Browse Courses</span>
        </a>
        <a href="/ims/portal/register_course.php" class="nav-item <?= $currentPage==='register_course'?'active':'' ?>">
            <i class="nav-icon fa fa-file-signature"></i> <span class="nav-text">Register for Course</span>
        </a>
    </nav>
    <div class="sidebar-profile">
        <div class="profile-card">
            <div class="profile-avatar"><?= $initials ?></div>
            <div style="min-width:0">
                <div class="profile-name"><?= htmlspecialchars($displayName) ?></div>
                <div class="profile-role">Participant</div>
            </div>
        </div>
        <a href="/ims/logout.php" class="btn-logout"><i class="fa fa-right-from-bracket"></i> <span class="nav-text">Sign Out</span></a>
    </div>
</aside>
<div id="sidebarOverlay" class="sidebar-overlay"></div>

<!-- MAIN -->
<div id="main" class="main sidebar-closed">
    <div class="topbar">
        <button class="sidebar-open-btn" type="button" onclick="openNav()"><i class="fa fa-bars"></i></button>
        <div class="topbar-title"><?= htmlspecialchars($pageTitle ?? 'Portal') ?></div>
        <div class="topbar-actions">
            <div class="topbar-date" style="font-size:12px;color:var(--text-muted);background:var(--surface2);border:1px solid var(--border);padding:5px 12px;border-radius:20px">
                <i class="fa fa-calendar-days" style="margin-right:5px;color:var(--orange)"></i><?= date('d M Y') ?>
            </div>
            <?php if ($notifCount > 0): ?>
            <div class="notif-btn" title="<?= $notifCount ?> notification(s)">
                <i class="fa fa-bell"></i>
                <span class="notif-dot"></span>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="page-content">

<?php if (isset($_SESSION['flash'])): ?>
<div class="alert alert-<?= htmlspecialchars($_SESSION['flash']['type']) ?>">
    <i class="fa fa-<?= $_SESSION['flash']['type']==='success'?'circle-check':'circle-exclamation' ?>"></i>
    <?= htmlspecialchars($_SESSION['flash']['msg']) ?>
</div>
<?php unset($_SESSION['flash']); endif; ?>

<div id="toast-container"></div>
<script>
function showToast(msg,type='success'){const t=document.createElement('div');t.className=`toast ${type}`;const i=document.createElement('i');i.className=`fa fa-${type==='success'?'circle-check':'circle-exclamation'}`;t.appendChild(i);t.appendChild(document.createTextNode(' '+msg));document.getElementById('toast-container').appendChild(t);setTimeout(()=>t.remove(),3200);}
</script>
