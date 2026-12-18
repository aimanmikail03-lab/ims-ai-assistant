<?php
// ============================================================
// IMS v2 — Admin Header/Sidebar  |  includes/header.php
// ============================================================
if (!defined('IMS_ROOT')) define('IMS_ROOT', dirname(__DIR__));
require_once IMS_ROOT . '/includes/security.php';
require_once IMS_ROOT . '/includes/db.php';
require_once IMS_ROOT . '/includes/auth.php';
requireAdmin();
sendSecurityHeaders();

$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$db = getDB();
$pendingRegs = $db->query("SELECT COUNT(*) FROM registrations WHERE status='Registered'")->fetchColumn();
$pendingEvals= $db->query("SELECT COUNT(*) FROM evaluations")->fetchColumn();
$displayName = $_SESSION['display_name'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'IMS') ?> — CENTEXS ITOP Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Barlow:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="/ims/public/assets/ai/chat_widget.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
    <script>(function(){var t=localStorage.getItem('ims_theme');if(t==='dark'){document.documentElement.setAttribute('data-theme','dark')}else if(t==='system'){if(window.matchMedia('(prefers-color-scheme:dark)').matches){document.documentElement.setAttribute('data-theme','dark')}}})();</script>
    <style>
        :root{--orange:#E85D04;--orange-light:#FF7A20;--orange-dim:rgba(232,93,4,0.12);--navy:#1A1F3C;--navy-mid:#252B4A;--navy-light:#323A60;--white:#FFFFFF;--bg:#F0F2F8;--surface:#FFFFFF;--surface2:#F7F8FC;--border:#E4E8F0;--text:#1A1F3C;--text-muted:#6B7280;--text-light:#9CA3AF;--green:#10B981;--green-dim:rgba(16,185,129,0.12);--red:#EF4444;--red-dim:rgba(239,68,68,0.12);--yellow:#F59E0B;--yellow-dim:rgba(245,158,11,0.12);--blue:#3B82F6;--blue-dim:rgba(59,130,246,0.12);--purple:#8B5CF6;--purple-dim:rgba(139,92,246,0.12);--sidebar-w:260px;--header-h:64px;--radius:10px;--radius-lg:16px;--radius-xl:20px;--shadow:0 1px 3px rgba(0,0,0,0.08);--shadow-md:0 4px 16px rgba(0,0,0,0.10);--shadow-lg:0 8px 32px rgba(0,0,0,0.12);--transition:0.25s cubic-bezier(.4,0,.2,1);--gradient-hero:linear-gradient(135deg,#1A1F3C 0%,#2D2A6E 50%,#E85D04 100%)}
        :root[data-theme="dark"]{--bg:#0f1117;--surface:#1a1d27;--surface2:#22263a;--border:#2d3248;--text:#e8edf5;--text-muted:#9ca3b8;--text-light:#6b728a;--navy:#e8edf5;--navy-mid:#c8cde0;--navy-light:#9ca3b8;--shadow:0 1px 3px rgba(0,0,0,0.3);--shadow-md:0 4px 16px rgba(0,0,0,0.35);--shadow-lg:0 8px 32px rgba(0,0,0,0.4)}
        [data-theme="dark"] .sidebar{background:#151929}
        [data-theme="dark"] .nav-section-label{color:rgba(255,255,255,.25)}
        [data-theme="dark"] .nav-item{color:rgba(255,255,255,.55)}
        [data-theme="dark"] .nav-item:hover{color:#fff;background:rgba(255,255,255,.06)}
        [data-theme="dark"] .sidebar-footer .sys-info{color:rgba(255,255,255,.25)}
        [data-theme="dark"] .sidebar-footer .sys-info strong{color:rgba(255,255,255,.45)}
        *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
        html,body{height:100%}
        body{font-family:'Inter','Barlow',sans-serif;background:var(--bg);color:var(--text);font-size:14px;line-height:1.6}
        a{text-decoration:none;color:inherit}
        button{cursor:pointer;border:none;background:none;font-family:inherit}
        input,select,textarea{font-family:inherit;color:inherit}
        table{border-collapse:collapse;width:100%}
        .layout{display:flex;min-height:100vh}
        .sidebar{width:var(--sidebar-w);background:var(--navy);display:flex;flex-direction:column;position:fixed;top:0;left:0;height:100vh;z-index:100;overflow:hidden;transition:width .35s ease}
        .sidebar.closed{width:70px}
        .sidebar.open{width:var(--sidebar-w)}
        .sidebar.closed .sidebar-brand{justify-content:center;padding:20px 0 16px;gap:0}
        .sidebar.closed .brand-name,.sidebar.closed .brand-sub,.sidebar.closed .nav-section-label,.sidebar.closed .sidebar-footer .sys-info,.sidebar.closed .closebtn{display:none}
        .sidebar.closed .nav-item{justify-content:center;padding:12px 0;gap:0}
        .sidebar.closed .sidebar-nav{flex:1;overflow-y:auto;display:flex;flex-direction:column;gap:14px}
        .sidebar.closed .nav-text{display:none}
        .sidebar.closed .nav-badge{display:none}
        .sidebar.closed .btn-logout{justify-content:center;padding:6px 0}
        .sidebar.closed .sidebar-footer{padding:12px 0;display:flex;justify-content:center}
        .sidebar-brand{display:flex;align-items:center;gap:12px;padding:20px 20px 16px;border-bottom:1px solid rgba(255,255,255,0.08)}
        .brand-logo{width:40px;height:40px;background:var(--orange);border-radius:10px;display:flex;align-items:center;justify-content:center;font-weight:700;color:#fff;font-size:16px;flex-shrink:0}
        .brand-name{font-weight:700;color:#fff;font-size:15px;line-height:1.2;white-space:nowrap}
        .brand-sub{font-size:10px;color:rgba(255,255,255,0.45);text-transform:uppercase;letter-spacing:.08em;white-space:nowrap}
        .sidebar-nav{flex:1;overflow-y:auto;padding:12px 0;scrollbar-width:none;-ms-overflow-style:none}
        .sidebar-nav::-webkit-scrollbar{display:none}
        .nav-section-label{font-size:10px;font-weight:600;text-transform:uppercase;letter-spacing:.1em;color:rgba(255,255,255,.3);padding:12px 20px 4px;white-space:nowrap}
        .nav-item{display:flex;align-items:center;gap:12px;padding:10px 20px;color:rgba(255,255,255,.65);font-size:13.5px;font-weight:500;position:relative;transition:background var(--transition),color var(--transition);white-space:nowrap}
        .nav-item:hover{background:rgba(255,255,255,.06);color:#fff}
        .nav-item.active{background:var(--orange-dim);color:var(--orange-light)}
        .nav-item.active::before{content:'';position:absolute;left:0;top:8px;bottom:8px;width:3px;background:var(--orange);border-radius:0 3px 3px 0}
        .nav-icon{width:18px;text-align:center;font-size:15px;flex-shrink:0}
        .nav-badge{margin-left:auto;background:var(--orange);color:#fff;font-size:10px;font-weight:700;padding:2px 7px;border-radius:20px;min-width:20px;text-align:center}
        .sidebar-footer{padding:12px 20px;border-top:1px solid rgba(255,255,255,.08)}
        .sidebar-footer .sys-info{font-size:10px;color:rgba(255,255,255,.3);line-height:1.8}
        .sidebar-footer .sys-info strong{color:rgba(255,255,255,.5)}
        .main{margin-left:var(--sidebar-w);flex:1;display:flex;flex-direction:column;min-height:100vh;transition:margin-left .35s ease}
        .main.sidebar-closed{margin-left:70px}
        .sidebar-overlay{position:fixed;inset:0;background:rgba(0,0,0,0.4);opacity:0;visibility:hidden;transition:opacity .5s ease;z-index:90}
        .sidebar-overlay.active{opacity:1;visibility:visible}
        .sidebar-open-btn{width:42px;height:42px;border-radius:12px;border:1px solid var(--border);background:var(--surface2);color:var(--navy);display:flex;align-items:center;justify-content:center;margin-right:14px;transition:all var(--transition)}
        .sidebar-open-btn:hover{background:var(--border)}
        .closebtn{position:absolute;top:16px;right:18px;font-size:32px;color:#fff;background:transparent;border:none;cursor:pointer;line-height:1}
        @media (max-width:768px){
            .sidebar{width:var(--sidebar-w)!important;transition:transform .4s ease;transform:translateX(-100%)}
            .sidebar.closed{transform:translateX(-100%)}
            .sidebar.open{transform:translateX(0)}
            .sidebar.closed .sidebar-brand,.sidebar.closed .nav-item,.sidebar.closed .btn-logout,.sidebar.closed .sidebar-footer{justify-content:flex-start}
            .sidebar.closed .sidebar-brand{padding:20px 20px 16px;gap:12px}
            .sidebar.closed .nav-item{padding:10px 20px;gap:12px}
            .sidebar.closed .btn-logout{padding:6px 12px}
            .sidebar.closed .sidebar-footer{padding:12px 20px;display:block}
            .sidebar.closed .brand-name,.sidebar.closed .brand-sub,.sidebar.closed .nav-text,.sidebar.closed .nav-section-label,.sidebar.closed .sidebar-footer .sys-info,.sidebar.closed .closebtn,.sidebar.closed .nav-badge{display:block}
            .sidebar.closed .nav-badge{display:inline-block}
            .main,.main.sidebar-closed{margin-left:0}
        }
        .topbar{height:var(--header-h);background:var(--surface);border-bottom:1px solid var(--border);display:flex;align-items:center;padding:0 28px;gap:16px;position:sticky;top:0;z-index:50}
        .topbar-title{font-size:17px;font-weight:700;color:var(--navy);flex:1}
        .topbar-actions{display:flex;align-items:center;gap:12px}
        .topbar-date{font-size:12px;color:var(--text-muted);background:var(--surface2);border:1px solid var(--border);padding:5px 12px;border-radius:20px}
        .topbar-user{display:flex;align-items:center;gap:8px;font-size:13px;font-weight:500;color:var(--navy)}
        .user-avatar{width:34px;height:34px;border-radius:50%;background:var(--orange);color:#fff;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700}
        .btn-logout{font-size:12px;color:rgba(255,255,255,.5);padding:6px 12px;border-radius:8px;transition:all var(--transition);display:flex;align-items:center;gap:6px;margin-top:8px;width:100%}
        .btn-logout:hover{background:rgba(239,68,68,.15);color:#FC8181}
        .page-content{padding:28px;flex:1}
        .page-header{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-bottom:24px}
        .page-header-left h1{font-size:22px;font-weight:700;color:var(--navy)}
        .page-header-left p{font-size:13px;color:var(--text-muted);margin-top:2px}
        .breadcrumb{display:flex;align-items:center;gap:8px;margin-bottom:10px;font-size:12px;color:var(--text-light);padding:6px 12px;background:var(--surface2);border:1px solid var(--border);border-radius:8px;width:fit-content}
        .breadcrumb a{color:var(--orange);font-weight:600;text-decoration:none;transition:color var(--transition)}
        .breadcrumb a:hover{color:var(--orange-light)}
        .breadcrumb .sep{color:var(--text-light);font-size:10px}
        .card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-lg);box-shadow:var(--shadow)}
        .card-header{padding:18px 22px 14px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between}
        .card-title{font-size:14px;font-weight:700;color:var(--navy);display:flex;align-items:center;gap:8px}
        .card-title i{color:var(--orange)}
        .card-body{padding:22px}
        .kpi-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:24px}
        .kpi-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-lg);padding:20px 22px;box-shadow:var(--shadow);display:flex;align-items:flex-start;gap:16px;transition:transform var(--transition),box-shadow var(--transition)}
        .kpi-card:hover{transform:translateY(-2px);box-shadow:var(--shadow-md)}
        .kpi-icon{width:48px;height:48px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0}
        .kpi-icon.orange{background:var(--orange-dim);color:var(--orange)}
        .kpi-icon.green{background:var(--green-dim);color:var(--green)}
        .kpi-icon.blue{background:var(--blue-dim);color:var(--blue)}
        .kpi-icon.yellow{background:var(--yellow-dim);color:var(--yellow)}
        .kpi-icon.red{background:var(--red-dim);color:var(--red)}
        .kpi-body{flex:1;min-width:0}
        .kpi-value{font-size:28px;font-weight:700;color:var(--navy);line-height:1}
        .kpi-label{font-size:12px;color:var(--text-muted);margin-top:4px;font-weight:500}
        .kpi-sub{font-size:11px;color:var(--text-light);margin-top:2px}
        .table-responsive{overflow-x:auto}
        .data-table{width:100%;font-size:13px}
        .data-table thead th{background:var(--surface2);color:var(--text-muted);font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.06em;padding:10px 14px;text-align:left;border-bottom:1px solid var(--border);white-space:nowrap}
        .data-table tbody tr{border-bottom:1px solid var(--border);transition:background var(--transition)}
        .data-table tbody tr:last-child{border-bottom:none}
        .data-table tbody tr:hover{background:var(--surface2)}
        .data-table tbody td{padding:11px 14px;color:var(--text);vertical-align:middle}
        .data-table .col-num{width:44px;text-align:center;color:var(--text-muted)}
        .badge{display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600}
        .badge-green{background:var(--green-dim);color:#059669}
        .badge-red{background:var(--red-dim);color:#DC2626}
        .badge-orange{background:var(--orange-dim);color:var(--orange)}
        .badge-blue{background:var(--blue-dim);color:#2563EB}
        .badge-yellow{background:var(--yellow-dim);color:#B45309}
        .badge-gray{background:#F3F4F6;color:#6B7280}
        .btn{display:inline-flex;align-items:center;gap:7px;padding:8px 16px;border-radius:var(--radius);font-size:13px;font-weight:600;transition:all var(--transition)}
        .btn-primary{background:var(--orange);color:#fff}
        .btn-primary:hover{background:var(--orange-light)}
        .btn-secondary{background:var(--surface2);color:var(--navy);border:1px solid var(--border)}
        .btn-secondary:hover{background:var(--border)}
        .btn-danger{background:var(--red-dim);color:var(--red)}
        .btn-danger:hover{background:var(--red);color:#fff}
        .btn-sm{padding:5px 11px;font-size:12px}
        .btn-icon{width:32px;height:32px;padding:0;justify-content:center;border-radius:8px}
        .form-grid{display:grid;gap:16px}
        .form-grid-2{grid-template-columns:1fr 1fr}
        .form-grid-3{grid-template-columns:1fr 1fr 1fr}
        .form-group{display:flex;flex-direction:column;gap:6px}
        .form-group label{font-size:12px;font-weight:600;color:var(--navy)}
        .form-group label .req{color:var(--red);margin-left:2px}
        .form-control{padding:9px 12px;border:1.5px solid var(--border);border-radius:var(--radius);font-size:13px;color:var(--text);background:var(--surface);transition:border-color var(--transition);width:100%}
        .form-control:focus{outline:none;border-color:var(--orange)}
        select.form-control{appearance:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='%236B7280' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14L2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 10px center;padding-right:30px}
        .form-hint{font-size:11px;color:var(--text-light)}
        .form-section-title{font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--orange);border-bottom:1px solid var(--border);padding-bottom:8px;margin-bottom:4px}
        .filter-bar{display:flex;align-items:center;gap:10px;margin-bottom:16px;flex-wrap:wrap}
        .search-wrap{position:relative;flex:1;min-width:200px;max-width:340px}
        .search-wrap input{padding-left:36px}
        .search-wrap .fa{position:absolute;left:11px;top:50%;transform:translateY(-50%);color:var(--text-muted);font-size:13px}
        .alert{padding:12px 16px;border-radius:var(--radius);font-size:13px;font-weight:500;margin-bottom:16px;display:flex;align-items:center;gap:10px}
        .alert-success{background:var(--green-dim);color:#065F46;border:1px solid #A7F3D0}
        .alert-error{background:var(--red-dim);color:#991B1B;border:1px solid #FECACA}
        .alert-info{background:var(--blue-dim);color:#1E40AF;border:1px solid #BFDBFE}
        .modal-backdrop{position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:200;display:none;align-items:center;justify-content:center}
        .modal-backdrop.open{display:flex}
        .modal{background:var(--surface);border-radius:var(--radius-lg);box-shadow:0 20px 60px rgba(0,0,0,.2);width:90%;max-width:620px;max-height:calc(100vh - 40px);display:flex;flex-direction:column;overflow:hidden;}
        .modal form{display:flex;flex-direction:column;flex:1;min-height:0;}
        .modal-header{padding:18px 22px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between}
        .modal-title{font-size:15px;font-weight:700;color:var(--navy)}
        .modal-close{width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;color:var(--text-muted);transition:background var(--transition)}
        .modal-close:hover{background:var(--surface2)}
        .modal-body{flex:1;min-height:0;overflow-y:auto;padding:22px;}
        .modal-footer{padding:14px 22px;border-top:1px solid var(--border);display:flex;justify-content:flex-end;gap:10px}
        .pagination{display:flex;align-items:center;gap:6px;justify-content:flex-end;padding-top:12px}
        .page-btn{min-width:32px;height:32px;padding:0 8px;border:1px solid var(--border);border-radius:8px;font-size:12px;font-weight:600;color:var(--text-muted);display:flex;align-items:center;justify-content:center;transition:all var(--transition)}
        .page-btn:hover,.page-btn.active{background:var(--orange);color:#fff;border-color:var(--orange)}
        .page-arrow{font-size:13px;padding:0 10px}
        .page-ellipsis{min-width:28px;height:32px;display:flex;align-items:center;justify-content:center;font-size:12px;color:var(--text-light);user-select:none}
        .empty-state{padding:60px 20px;text-align:center}
        .empty-state i{font-size:48px;color:var(--text-light);margin-bottom:16px;display:block}
        .empty-state h3{font-size:16px;font-weight:600;color:var(--navy);margin-bottom:6px}
        .empty-state p{font-size:13px;color:var(--text-muted)}
        #toast-container{position:fixed;bottom:24px;right:24px;z-index:9999;display:flex;flex-direction:column;gap:8px}
        .toast{background:var(--navy);color:#fff;padding:12px 18px;border-radius:var(--radius);font-size:13px;font-weight:500;box-shadow:var(--shadow-md);display:flex;align-items:center;gap:10px;animation:slideIn .2s ease;max-width:320px}
        .toast.success{border-left:4px solid var(--green)}
        .toast.error{border-left:4px solid var(--red)}
        @keyframes slideIn{from{transform:translateX(100%);opacity:0}to{transform:translateX(0);opacity:1}}
        .chart-wrap{position:relative}
        .text-muted{color:var(--text-muted)}.text-orange{color:var(--orange)}.text-navy{color:var(--navy)}
        .fw-600{font-weight:600}.fw-700{font-weight:700}.fs-12{font-size:12px}.fs-13{font-size:13px}
        .mt-16{margin-top:16px}.mt-24{margin-top:24px}.mb-16{margin-bottom:16px}.mb-24{margin-bottom:24px}
        .gap-8{gap:8px}.gap-12{gap:12px}.gap-16{gap:16px}
        .d-flex{display:flex}.align-center{align-items:center}.justify-between{justify-content:space-between}
        .flex-1{flex:1}.grid-2{display:grid;grid-template-columns:1fr 1fr;gap:16px}.grid-3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px}
        .truncate{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}

        /* ===== MODERN ADMIN STYLES ===== */
        .admin-hero{background:linear-gradient(135deg,#1A1F3C 0%,#252B4A 100%);border:1px solid rgba(255,255,255,0.06);border-radius:var(--radius-xl);padding:28px 32px;margin-bottom:28px;position:relative;overflow:hidden;box-shadow:var(--shadow-lg);animation:fadeDown .6s ease}
        .admin-hero::before{content:'';position:absolute;top:-90px;right:-70px;width:420px;height:420px;background:radial-gradient(circle,rgba(232,93,4,0.20) 0%,transparent 70%);pointer-events:none}
        .admin-hero::after{content:none}
        .admin-hero-top{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-bottom:18px;position:relative;z-index:1}
        .admin-hero-top h1{font-size:22px;font-weight:700;color:#fff}
        .admin-hero-top p{font-size:13px;color:rgba(255,255,255,0.7);margin-top:2px}
        .admin-hero-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;position:relative;z-index:1}
        .admin-stat-card{background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.10);border-radius:var(--radius-lg);padding:14px 16px;display:flex;align-items:center;gap:12px;transition:all var(--transition)}
        .admin-stat-card:hover{background:rgba(255,255,255,0.11)}
        .admin-stat-icon{width:38px;height:38px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:15px;flex-shrink:0}
        .admin-stat-icon.glass-orange,.admin-stat-icon.glass-green,.admin-stat-icon.glass-blue,.admin-stat-icon.glass-purple{background:rgba(232,93,4,0.18);color:#FF9A56}
        .admin-stat-val{font-size:20px;font-weight:800;color:#fff;line-height:1;letter-spacing:-0.3px}
        .admin-stat-lbl{font-size:11px;color:rgba(255,255,255,0.55);margin-top:1px;font-weight:500}

        .section-title{font-size:16px;font-weight:700;color:var(--navy);display:flex;align-items:center;gap:10px;margin-bottom:16px}
        .section-title i{color:var(--orange)}
        .section-title .title-line{flex:1;height:2px;background:linear-gradient(90deg,var(--orange),transparent);border-radius:2px;margin-left:8px}
        .admin-grid{display:grid;grid-template-columns:1fr 340px;gap:24px;animation:fadeUp .8s ease}

        .admin-chart-grid{display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:24px;animation:fadeUp .6s ease}
        .admin-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-lg);overflow:hidden;box-shadow:var(--shadow);transition:box-shadow var(--transition),transform var(--transition)}
        .admin-card:hover{box-shadow:var(--shadow-md)}
        .admin-card-header{padding:16px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between}
        .admin-card-header h3{font-size:14px;font-weight:700;color:var(--navy);display:flex;align-items:center;gap:8px}
        .admin-card-header h3 i{color:var(--orange)}
        .admin-card-body{padding:16px 20px}

        /* Top courses mini cards */
        .admin-top-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:28px;animation:fadeUp .6s ease}
        .admin-top-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-lg);padding:16px 18px;transition:all var(--transition);position:relative;overflow:hidden}
        .admin-top-card:hover{transform:translateY(-3px);box-shadow:var(--shadow-lg);border-color:var(--orange)}
        .admin-top-card .rank{font-size:10px;font-weight:700;color:var(--text-light);margin-bottom:6px}
        .admin-top-card .code{font-size:13px;font-weight:700;color:var(--navy);margin-bottom:2px}
        .admin-top-card .title{font-size:11px;color:var(--text-muted);margin-bottom:8px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .admin-top-card .enrolled{font-size:12px;color:var(--orange);font-weight:700}
        .admin-top-card .enrolled i{margin-right:3px}

        /* Enhanced table */
        .admin-table{width:100%;font-size:13px}
        .admin-table thead th{background:var(--surface2);color:var(--text-muted);font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.06em;padding:10px 14px;text-align:left;border-bottom:1px solid var(--border);white-space:nowrap}
        .admin-table tbody tr{border-bottom:1px solid var(--border);transition:background var(--transition)}
        .admin-table tbody tr:last-child{border-bottom:none}
        .admin-table tbody tr:hover{background:var(--surface2)}
        .admin-table tbody td{padding:11px 14px;color:var(--text);vertical-align:middle}

        /* Upcoming mini list */
        .admin-upcoming-item{display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid var(--border)}
        .admin-upcoming-item:last-child{border-bottom:none}
        .admin-upcoming-item .date-badge{width:44px;height:44px;background:var(--orange-dim);border-radius:10px;display:flex;flex-direction:column;align-items:center;justify-content:center;flex-shrink:0;font-size:16px;font-weight:800;color:var(--orange);line-height:1}
        .admin-upcoming-item .date-badge .mon{font-size:8px;text-transform:uppercase;font-weight:700}
        .admin-upcoming-item .info{min-width:0;flex:1}
        .admin-upcoming-item .info .code{font-size:13px;font-weight:600;color:var(--navy)}
        .admin-upcoming-item .info .title{font-size:11px;color:var(--text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}

        /* Pending tasks chips */
        .task-chips{display:flex;flex-direction:column;gap:10px}
        .task-chip{display:flex;align-items:center;gap:10px;padding:12px 14px;background:var(--surface2);border:1px solid var(--border);border-radius:12px;transition:all var(--transition)}
        .task-chip:hover{background:#fff;border-color:var(--orange)}
        .task-chip .count{font-size:18px;font-weight:800;color:var(--navy);min-width:30px;text-align:center}
        .task-chip .label{font-size:12px;color:var(--text-muted)}
        .task-chip .label strong{color:var(--navy)}
        .task-chip .status-dot{width:8px;height:8px;border-radius:50%;flex-shrink:0}
        .task-chip .status-dot.orange{background:var(--orange)}
        .task-chip .status-dot.green{background:var(--green)}
        .task-chip .status-dot.blue{background:var(--blue)}

        /* Charts */
        .chart-wrap{position:relative;height:220px}

        @keyframes fadeDown{from{opacity:0;transform:translateY(-16px)}to{opacity:1;transform:translateY(0)}}
        @keyframes fadeUp{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:translateY(0)}}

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

        /* ── Admin overlapping panel ─────────────────────── */
        .admin-section-shell { position:relative; margin-top:0; z-index:1; }
        .admin-section-panel { background:transparent; border-radius:0; box-shadow:none; padding:0; }
        .participant-description{color:var(--text-muted);font-size:14px;margin:8px 0 20px;line-height:1.6;}
    </style>
</head>
<body>
<div class="layout">
<aside id="mySidenav" class="sidebar closed">
    <div class="sidebar-brand">
        <img src="/ims/public/assets/logo.png" alt="CENTEXS Logo" style="width:40px;height:auto;flex-shrink:0;object-fit:contain;filter:brightness(0) invert(1);">
        <div style="display:flex;flex-direction:column;justify-content:center;">
            <div class="brand-name">CENTEXS IMS</div>
            <div class="brand-sub">Admin Portal</div>
        </div>
    </div>
    <button class="closebtn" type="button" onclick="closeNav()">&times;</button>
    <nav class="sidebar-nav">
        <div class="nav-section-label">Main</div>
        <a href="/ims/index.php" class="nav-item <?= $currentPage==='index'?'active':'' ?>"><i class="nav-icon fa fa-gauge"></i> <span class="nav-text">Dashboard</span></a>

        <div class="nav-section-label" style="margin-top:8px">Management</div>
        <a href="/ims/pages/courses.php" class="nav-item <?= $currentPage==='courses'?'active':'' ?>"><i class="nav-icon fa fa-book-open"></i> <span class="nav-text">Courses</span></a>
        <a href="/ims/pages/participants.php" class="nav-item <?= $currentPage==='participants'?'active':'' ?>"><i class="nav-icon fa fa-users"></i> <span class="nav-text">Participants</span></a>
        <a href="/ims/pages/registrations.php" class="nav-item <?= $currentPage==='registrations'?'active':'' ?>">
            <i class="nav-icon fa fa-file-signature"></i> <span class="nav-text">Registrations</span>
            <?php if($pendingRegs>0):?><span class="nav-badge"><?=$pendingRegs?></span><?php endif;?>
        </a>
        <a href="/ims/pages/enrolments.php" class="nav-item <?= $currentPage==='enrolments'?'active':'' ?>"><i class="nav-icon fa fa-graduation-cap"></i> <span class="nav-text">Enrolments</span></a>

        <div class="nav-section-label" style="margin-top:8px">Tools</div>
        <a href="/ims/pages/cert_builder.php" class="nav-item <?= $currentPage==='cert_builder'?'active':'' ?>"><i class="nav-icon fa fa-certificate"></i> <span class="nav-text">Cert Builder</span></a>
        <a href="/ims/pages/evaluations.php" class="nav-item <?= $currentPage==='evaluations'?'active':'' ?>">
            <i class="nav-icon fa fa-star-half-stroke"></i> <span class="nav-text">Evaluations</span>
            <?php if($pendingEvals>0):?><span class="nav-badge" style="background:var(--green)"><?=$pendingEvals?></span><?php endif;?>
        </a>

        <div class="nav-section-label" style="margin-top:8px">Analytics</div>
        <a href="/ims/pages/reports.php" class="nav-item <?= $currentPage==='reports'?'active':'' ?>"><i class="nav-icon fa fa-chart-bar"></i> <span class="nav-text">Reports</span></a>

        <div class="nav-section-label" style="margin-top:8px">Account</div>
        <a href="/ims/pages/profile.php" class="nav-item <?= $currentPage==='profile'?'active':'' ?>"><i class="nav-icon fa fa-user-gear"></i> <span class="nav-text">My Profile</span></a>
        <a href="/ims/pages/settings.php" class="nav-item <?= $currentPage==='settings'?'active':'' ?>"><i class="nav-icon fa fa-sliders"></i> <span class="nav-text">Settings</span></a>
    </nav>
    <div class="sidebar-footer">
        <div class="sys-info"><strong><?= htmlspecialchars($displayName) ?></strong><br>Administrator<br>IMS v2.0 · <?= date('Y') ?></div>
        <a href="/ims/logout.php" class="btn-logout"><i class="fa fa-right-from-bracket"></i> <span class="nav-text">Sign Out</span></a>
    </div>
</aside>
<div id="sidebarOverlay" class="sidebar-overlay"></div>
<div id="main" class="main sidebar-closed">
    <div class="topbar">
        <button class="sidebar-open-btn" type="button" onclick="openNav()"><i class="fa fa-bars"></i></button>
        <div class="topbar-title"><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?></div>
        <div class="topbar-actions">
            <div class="topbar-date"><i class="fa fa-calendar-days" style="margin-right:5px;color:var(--orange)"></i><?= date('d M Y') ?></div>
            <div class="topbar-user">
                <div class="user-avatar">A</div>
                <?= htmlspecialchars($displayName) ?>
            </div>
        </div>
    </div>
    <div class="page-content">
<?php if(isset($_SESSION['flash'])): ?>
<div class="alert alert-<?= htmlspecialchars($_SESSION['flash']['type']) ?>">
    <i class="fa fa-<?= $_SESSION['flash']['type']==='success'?'circle-check':'circle-exclamation' ?>"></i>
    <?= htmlspecialchars($_SESSION['flash']['msg']) ?>
</div>
<?php unset($_SESSION['flash']); endif; ?>
<div id="toast-container"></div>
<script>
function showToast(msg,type='success'){const t=document.createElement('div');t.className=`toast ${type}`;const i=document.createElement('i');i.className=`fa fa-${type==='success'?'circle-check':'circle-exclamation'}`;t.appendChild(i);t.appendChild(document.createTextNode(' '+msg));document.getElementById('toast-container').appendChild(t);setTimeout(()=>t.remove(),3200);}
</script>
