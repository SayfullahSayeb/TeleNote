<?php
$currentPage = $currentPage ?? 'feed';
$pageMeta = [
    'feed'      => ['title' => 'Feed',      'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
    'notes'     => ['title' => 'Notes',     'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
    'files'     => ['title' => 'Files',     'icon' => 'M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z'],
    'favorites' => ['title' => 'Favorites', 'icon' => 'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z'],
    'settings'  => ['title' => 'Settings',  'icon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z'],
];
$activeMeta = $pageMeta[$currentPage] ?? $pageMeta['feed'];
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>TeleNote — <?= htmlspecialchars($activeMeta['title'], ENT_QUOTES, 'UTF-8') ?></title>
<script>
  try{const s=JSON.parse(localStorage.getItem('telenote_workspace_settings')||'{}');if(s.theme)document.documentElement.dataset.theme=s.theme;}catch(e){}
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
/* ── Design Tokens ── */
:root {
  --green: #06C755;
  --green-dark: #05ad49;
  --green-light: rgba(6,199,85,.10);
  --bg: #F0F2F5;
  --surface: #FFFFFF;
  --surface2: #F7F8FA;
  --border: #E4E7ED;
  --text: #1A1C1E;
  --muted: #6B7280;
  --accent: var(--green);
  --radius-card: 20px;
  --radius-btn: 99px;
  --shadow: 0 2px 12px rgba(0,0,0,.07);
  --shadow-lg: 0 8px 32px rgba(0,0,0,.11);
  --sidebar-w: 240px;
  --header-h: 60px;
  --bottom-nav-h: 64px;
}
[data-theme="dark"] {
  --bg: #0F1117;
  --surface: #1C1F26;
  --surface2: #252830;
  --border: #2E323C;
  --text: #F1F3F5;
  --muted: #8A909E;
  --shadow: 0 2px 12px rgba(0,0,0,.3);
  --shadow-lg: 0 8px 32px rgba(0,0,0,.4);
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
html,body{height:100%;}
body{font-family:'Inter',system-ui,sans-serif;background:var(--bg);color:var(--text);font-size:14px;-webkit-font-smoothing:antialiased;}

/* ── Layout shell ── */
.app-shell{display:flex;min-height:100vh;}

/* ── Sidebar ── */
.sidebar{
  width:var(--sidebar-w);flex-shrink:0;
  background:var(--surface);border-right:1px solid var(--border);
  display:flex;flex-direction:column;
  position:fixed;top:0;left:0;bottom:0;z-index:100;
  transition:transform .22s ease;
}
.sidebar-logo{padding:20px 18px 14px;display:flex;align-items:center;gap:10px;border-bottom:1px solid var(--border);}
.sidebar-logo-icon{width:36px;height:36px;border-radius:10px;background:var(--green);display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.sidebar-logo-icon svg{width:20px;height:20px;fill:#fff;}
.sidebar-logo-name{font-size:17px;font-weight:800;letter-spacing:-.4px;color:var(--text);}
.sidebar-nav{flex:1;overflow-y:auto;padding:12px 10px;}
.nav-item{
  display:flex;align-items:center;gap:10px;padding:10px 12px;
  border-radius:12px;font-size:14px;font-weight:500;color:var(--muted);
  text-decoration:none;transition:background .15s,color .15s;
  margin-bottom:2px;
}
.nav-item svg{width:18px;height:18px;flex-shrink:0;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;}
.nav-item:hover{background:var(--surface2);color:var(--text);}
.nav-item.active{background:var(--green-light);color:var(--green);font-weight:600;}
[data-theme="dark"] .nav-item.active{color:#4ade80;background:rgba(74,222,128,.1);}
.sidebar-footer{padding:14px 10px;border-top:1px solid var(--border);}

/* ── Main area ── */
.main-wrap{margin-left:var(--sidebar-w);flex:1;display:flex;flex-direction:column;min-width:0;}

/* ── Header ── */
.top-bar{
  height:var(--header-h);background:var(--surface);border-bottom:1px solid var(--border);
  display:flex;align-items:center;gap:10px;padding:0 20px;
  position:sticky;top:0;z-index:50;
}
.hamburger{display:none;background:none;border:none;cursor:pointer;padding:4px;}
.hamburger svg{width:22px;height:22px;stroke:var(--muted);fill:none;stroke-width:2;stroke-linecap:round;}
.search-wrap{flex:1;max-width:380px;position:relative;}
.search-wrap svg{position:absolute;left:12px;top:50%;transform:translateY(-50%);width:16px;height:16px;stroke:var(--muted);fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;}
.search-wrap input{
  width:100%;background:var(--surface2);border:1px solid var(--border);
  border-radius:var(--radius-btn);padding:8px 14px 8px 36px;
  font-size:13px;font-family:inherit;color:var(--text);outline:none;
  transition:border-color .18s,box-shadow .18s;
}
.search-wrap input:focus{border-color:var(--green);box-shadow:0 0 0 3px rgba(6,199,85,.15);}
.search-wrap input::placeholder{color:var(--muted);}
.top-bar-actions{margin-left:auto;display:flex;align-items:center;gap:8px;}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;border:none;cursor:pointer;font-family:inherit;font-weight:600;transition:all .18s;text-decoration:none;}
.btn-green{background:var(--green);color:#fff;border-radius:var(--radius-btn);padding:8px 18px;font-size:13px;}
.btn-green:hover{background:var(--green-dark);}
.btn-ghost{background:var(--surface2);color:var(--text);border:1px solid var(--border);border-radius:var(--radius-btn);padding:8px 14px;font-size:13px;}
.btn-ghost:hover{border-color:var(--muted);}
.btn-icon{background:var(--surface2);border:1px solid var(--border);border-radius:50%;width:36px;height:36px;padding:0;color:var(--muted);}
.btn-icon svg{width:18px;height:18px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;}
.btn-icon:hover{border-color:var(--green);color:var(--green);}

/* ── Page content ── */
.page-content{flex:1;padding:24px;max-width:760px;width:100%;margin:0 auto;}

/* ── Page header ── */
.page-hd{margin-bottom:20px;}
.page-hd h1{font-size:22px;font-weight:800;letter-spacing:-.4px;color:var(--text);}
.page-hd p{margin-top:4px;font-size:13px;color:var(--muted);}
.page-hd-row{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;}

/* ── Cards ── */
.card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-card);box-shadow:var(--shadow);overflow:hidden;}

/* ── Feed composer ── */
.composer{padding:16px;}
.composer-row{display:flex;gap:12px;align-items:flex-start;}
.avatar{width:40px;height:40px;border-radius:50%;background:var(--green-light);color:var(--green);font-weight:700;font-size:15px;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
[data-theme="dark"] .avatar{color:#4ade80;background:rgba(74,222,128,.1);}
.composer-body{flex:1;min-width:0;}
.composer textarea{
  width:100%;background:var(--surface2);border:1px solid var(--border);
  border-radius:14px;padding:12px 14px;font-size:14px;
  font-family:inherit;color:var(--text);resize:none;outline:none;
  transition:border-color .18s,box-shadow .18s;
  line-height:1.6;
}
.composer textarea:focus{border-color:var(--green);box-shadow:0 0 0 3px rgba(6,199,85,.12);}
.composer textarea::placeholder{color:var(--muted);}
.composer-actions{display:flex;align-items:center;justify-content:space-between;margin-top:10px;flex-wrap:wrap;gap:8px;}
.composer-tools{display:flex;gap:6px;}
.chip{background:var(--surface2);border:1px solid var(--border);border-radius:var(--radius-btn);padding:6px 14px;font-size:12px;font-weight:500;color:var(--muted);cursor:pointer;font-family:inherit;transition:all .15s;}
.chip:hover{border-color:var(--green);color:var(--green);}
.progress-bar-wrap{margin-top:8px;height:4px;background:var(--border);border-radius:4px;overflow:hidden;display:none;}
.progress-bar{height:100%;background:var(--green);border-radius:4px;width:0%;transition:width .2s;}

/* ── RTE toolbar ── */
.rte-btn{background:none;border:1px solid transparent;border-radius:6px;padding:4px 8px;font-size:12px;font-weight:600;color:var(--text);cursor:pointer;font-family:inherit;transition:background .15s,border-color .15s;line-height:1.4;}
.rte-btn:hover{background:var(--surface);border-color:var(--border);}
.rte-btn.active{background:var(--green);color:#fff;border-color:transparent;}
#rteEditor:focus{box-shadow:0 0 0 3px rgba(6,199,85,.12);}
#rteEditor h1{font-size:22px;font-weight:800;margin:8px 0 4px;}
#rteEditor h2{font-size:18px;font-weight:700;margin:8px 0 4px;}
#rteEditor h3{font-size:15px;font-weight:700;margin:6px 0 4px;}
#rteEditor blockquote{border-left:3px solid var(--green);padding-left:12px;color:var(--muted);margin:6px 0;}
#rteEditor code{background:var(--surface);border-radius:4px;padding:1px 5px;font-size:12px;font-family:monospace;}
#rteEditor ul{padding-left:20px;margin:4px 0;}
#rteEditor ol{padding-left:20px;margin:4px 0;}
#rteEditor li{margin-bottom:2px;}
#rteEditor hr{border:none;border-top:1px solid var(--border);margin:10px 0;}

.post{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-card);box-shadow:var(--shadow);overflow:hidden;}
.post-inner{padding:16px;}
.post-header{display:flex;align-items:flex-start;justify-content:space-between;gap:8px;}
.post-meta{font-size:13px;font-weight:600;color:var(--text);}
.post-time{font-size:12px;color:var(--muted);margin-top:2px;}
.post-body{margin-top:10px;font-size:14px;line-height:1.7;color:var(--text);}
.post-file-block{margin-top:10px;background:var(--surface2);border:1px solid var(--border);border-radius:14px;padding:12px 14px;display:flex;align-items:center;justify-content:space-between;gap:10px;}
.post-file-name{font-size:13px;font-weight:600;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.post-file-meta{font-size:12px;color:var(--muted);margin-top:2px;}
.file-badge{background:var(--surface);border:1px solid var(--border);border-radius:6px;padding:3px 8px;font-size:11px;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.04em;flex-shrink:0;}
.post-footer{display:flex;align-items:center;gap:16px;margin-top:0;padding:10px 16px;border-top:1px solid var(--border);}
.post-action{background:none;border:none;cursor:pointer;font-size:12px;font-weight:500;color:var(--muted);font-family:inherit;display:flex;align-items:center;gap:5px;transition:color .15s;padding:0;}
.post-action:hover{color:var(--green);}
.post-action svg{width:14px;height:14px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;}
.post-menu-wrap{position:relative;}
.post-menu-btn{background:none;border:none;cursor:pointer;color:var(--muted);width:28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:16px;transition:background .15s;}
.post-menu-btn:hover{background:var(--surface2);}
.dropdown-menu{position:absolute;right:0;top:calc(100% + 4px);background:var(--surface);border:1px solid var(--border);border-radius:12px;box-shadow:var(--shadow-lg);min-width:140px;padding:6px;z-index:200;display:none;}
.dropdown-menu.open{display:block;}
.dropdown-item{display:block;width:100%;background:none;border:none;padding:8px 12px;border-radius:8px;font-size:13px;font-weight:500;color:var(--text);cursor:pointer;text-align:left;font-family:inherit;transition:background .15s;}
.dropdown-item:hover{background:var(--surface2);}
.dropdown-item.danger{color:#ef4444;}
.dropdown-item.danger:hover{background:rgba(239,68,68,.08);}

/* ── Image Collage ── */
/* Collage sits outside the post-inner padding, edge-to-edge */
.img-collage{display:grid;gap:2px;overflow:hidden;background:var(--border);}
.img-collage.n1{grid-template-columns:1fr;}
.img-collage.n2{grid-template-columns:1fr 1fr;}
.img-collage.n3{grid-template-columns:2fr 1fr;}
.img-collage.n4{grid-template-columns:1fr 1fr;}
.img-collage.n-many{grid-template-columns:1fr 1fr 1fr;}
.ci{position:relative;overflow:hidden;background:var(--surface2);}
.ci .skeleton{position:absolute;inset:0;border-radius:0;}
.img-collage.n1 .ci{height:320px;}
.img-collage.n2 .ci{height:260px;}
.img-collage.n3 .ci{height:200px;}
.img-collage.n3 .ci:first-child{grid-row:span 2;height:402px;}
.img-collage.n4 .ci{height:200px;}
.img-collage.n-many .ci{height:160px;}
.ci img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .25s;cursor:pointer;}
.ci img:hover{transform:scale(1.04);}
.ci-more{position:absolute;inset:0;background:rgba(0,0,0,.55);display:flex;align-items:center;justify-content:center;font-size:24px;font-weight:800;color:#fff;cursor:pointer;letter-spacing:-1px;}

/* ── Empty state ── */
.empty-state{text-align:center;padding:48px 24px;}
.empty-state svg{width:48px;height:48px;stroke:var(--border);fill:none;stroke-width:1.5;stroke-linecap:round;stroke-linejoin:round;margin-bottom:14px;}
.empty-state h3{font-size:16px;font-weight:700;color:var(--text);}
.empty-state p{margin-top:6px;font-size:13px;color:var(--muted);}

/* ── Feed count pill ── */
.count-pill{display:inline-flex;background:var(--surface2);border:1px solid var(--border);border-radius:var(--radius-btn);padding:5px 12px;font-size:12px;font-weight:600;color:var(--muted);}

/* ── Files sort ── */
.sort-select{background:var(--surface2);border:1px solid var(--border);border-radius:var(--radius-btn);padding:7px 14px;font-size:13px;font-family:inherit;color:var(--text);outline:none;cursor:pointer;}
.sort-select:focus{border-color:var(--green);}

/* ── Settings ── */
.settings-section{padding:20px;}
.settings-section + .settings-section{border-top:1px solid var(--border);}
.settings-label{display:block;font-size:13px;font-weight:600;color:var(--text);margin-bottom:6px;}
.settings-input{
  width:100%;background:var(--surface2);border:1px solid var(--border);
  border-radius:12px;padding:10px 14px;font-size:14px;
  font-family:inherit;color:var(--text);outline:none;
  transition:border-color .18s,box-shadow .18s;
}
.settings-input:focus{border-color:var(--green);box-shadow:0 0 0 3px rgba(6,199,85,.12);}
.settings-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
.settings-status{font-size:13px;color:var(--muted);margin-left:8px;}

/* ── Skeleton ── */
.skeleton{position:relative;overflow:hidden;background:var(--surface2);border-radius:12px;}
.skeleton::after{content:'';position:absolute;inset:0;transform:translateX(-100%);background:linear-gradient(90deg,transparent,rgba(255,255,255,.35),transparent);animation:shimmer 1.2s infinite;}
[data-theme="dark"] .skeleton::after{background:linear-gradient(90deg,transparent,rgba(255,255,255,.08),transparent);}
@keyframes shimmer{100%{transform:translateX(100%);}}
.skel-post{padding:16px;display:flex;gap:12px;}
.skel-post .skel-av{width:40px;height:40px;border-radius:50%;flex-shrink:0;}
.skel-post .skel-body{flex:1;}
.skel-line{border-radius:6px;margin-bottom:8px;}

/* ── Overlay / Modals ── */
.overlay{display:none;position:fixed;inset:0;z-index:300;align-items:center;justify-content:center;padding:16px;background:rgba(0,0,0,.45);backdrop-filter:blur(4px);}
.overlay.open{display:flex;}
.modal{background:var(--surface);border-radius:24px;box-shadow:var(--shadow-lg);width:100%;max-width:640px;max-height:90vh;overflow-y:auto;display:flex;flex-direction:column;}
.modal-header{padding:20px 24px 16px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;gap:10px;flex-shrink:0;}
.modal-title{font-size:18px;font-weight:800;color:var(--text);}
.modal-close{background:var(--surface2);border:1px solid var(--border);border-radius:50%;width:32px;height:32px;cursor:pointer;display:flex;align-items:center;justify-content:center;color:var(--muted);font-size:18px;line-height:1;flex-shrink:0;transition:border-color .15s;}
.modal-close:hover{border-color:var(--muted);}
.modal-body{padding:20px 24px;flex:1;display:flex;flex-direction:column;gap:14px;}
.modal-footer{padding:16px 24px;border-top:1px solid var(--border);display:flex;align-items:center;gap:10px;flex-shrink:0;}
.input-field{background:var(--surface2);border:1px solid var(--border);border-radius:12px;padding:10px 14px;font-size:14px;font-family:inherit;color:var(--text);outline:none;transition:border-color .18s,box-shadow .18s;width:100%;}
.input-field:focus{border-color:var(--green);box-shadow:0 0 0 3px rgba(6,199,85,.12);}
.input-field::placeholder{color:var(--muted);}
textarea.input-field{resize:none;line-height:1.6;}
.input-label{font-size:13px;font-weight:600;color:var(--text);margin-bottom:5px;display:block;}
.input-group{display:flex;flex-direction:column;}
.toolbar{display:flex;gap:6px;flex-wrap:wrap;}
.toolbar .chip{font-size:11px;padding:5px 10px;}
.grid-2{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
.checkbox-row{display:flex;align-items:center;gap:8px;font-size:13px;color:var(--text);}
.checkbox-row input[type=checkbox]{width:16px;height:16px;accent-color:var(--green);}
.preview-box{background:var(--surface2);border:1px solid var(--border);border-radius:14px;padding:14px;min-height:60px;}
.preview-label{font-size:11px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--muted);margin-bottom:8px;}
.md-preview{font-size:14px;line-height:1.7;color:var(--text);}

/* ── Toast ── */
#toastContainer{position:fixed;bottom:80px;right:16px;z-index:500;display:flex;flex-direction:column;gap:8px;width:300px;}
.toast{background:var(--surface);border:1px solid var(--border);border-radius:14px;padding:12px 16px;font-size:13px;font-weight:500;box-shadow:var(--shadow-lg);animation:slideUp .25s ease;}
.toast.success{border-color:rgba(6,199,85,.35);color:var(--green);}
.toast.error{border-color:rgba(239,68,68,.35);color:#ef4444;}
@keyframes slideUp{from{opacity:0;transform:translateY(12px);}to{opacity:1;transform:translateY(0);}}

/* ── Mobile drawer ── */
.mobile-backdrop{display:none;position:fixed;inset:0;z-index:150;background:rgba(0,0,0,.4);}
.mobile-backdrop.open{display:block;}
@media(max-width:768px){
  .sidebar{transform:translateX(-100%);}
  .sidebar.open{transform:translateX(0);}
  .main-wrap{margin-left:0;}
  .hamburger{display:flex;}
  .page-content{padding:16px 14px 90px;}
  .settings-grid{grid-template-columns:1fr;}
  .grid-2{grid-template-columns:1fr;}
  #toastContainer{bottom:76px;right:10px;width:calc(100% - 20px);}
  .top-bar{padding:0 12px;}
}

/* ── Bottom nav (mobile) ── */
.bottom-nav{
  display:none;position:fixed;bottom:0;left:0;right:0;z-index:100;
  background:var(--surface);border-top:1px solid var(--border);
  height:var(--bottom-nav-h);
  display:none;align-items:center;justify-content:space-around;padding:0 4px;
}
.bnav-item{display:flex;flex-direction:column;align-items:center;gap:3px;text-decoration:none;color:var(--muted);font-size:10px;font-weight:600;padding:6px 14px;border-radius:12px;transition:color .15s;}
.bnav-item svg{width:22px;height:22px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;}
.bnav-item.active{color:var(--green);}
[data-theme="dark"] .bnav-item.active{color:#4ade80;}
@media(max-width:768px){.bottom-nav{display:flex;}}
</style>
</head>
<body>

<div class="mobile-backdrop" id="mobileBackdrop"></div>

<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo">
    <div class="sidebar-logo-icon">
      <svg viewBox="0 0 24 24"><path d="M22.265 2.428a1.5 1.5 0 0 0-1.566-.32L2.264 9.355a1.5 1.5 0 0 0 .1 2.843l4.514 1.384 2.139 6.418a1 1 0 0 0 1.737.29l2.695-3.234 4.962 3.747a1.5 1.5 0 0 0 2.337-1.05l2-15a1.5 1.5 0 0 0-.483-1.325z"/></svg>
    </div>
    <span class="sidebar-logo-name">TeleNote</span>
  </div>
  <nav class="sidebar-nav">
    <?php foreach ($pageMeta as $page => $meta): ?>
    <a href="<?= htmlspecialchars(telenote_url('/dashboard.php?page=' . $page), ENT_QUOTES, 'UTF-8') ?>"
       class="nav-item <?= $currentPage === $page ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24"><path d="<?= $meta['icon'] ?>"/></svg>
      <?= htmlspecialchars($meta['title'], ENT_QUOTES, 'UTF-8') ?>
    </a>
    <?php endforeach; ?>
  </nav>
  <div class="sidebar-footer">
    <a href="<?= htmlspecialchars(telenote_url('/index.php'), ENT_QUOTES, 'UTF-8') ?>" class="nav-item" style="font-size:13px;">
      <svg viewBox="0 0 24 24"><path d="M15 19l-7-7 7-7"/></svg>
      Back to Setup
    </a>
  </div>
</aside>

<div class="app-shell">
<div class="main-wrap">

  <!-- Top bar -->
  <header class="top-bar">
    <button class="hamburger btn" id="openSidebar" type="button" aria-label="Menu">
      <svg viewBox="0 0 24 24"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
    </button>
    <div class="search-wrap">
      <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <input id="globalSearch" type="search" placeholder="Search…">
    </div>
    <div class="top-bar-actions">
      <?php if ($currentPage !== 'settings'): ?>
      <button id="headerNewNoteButton" class="btn btn-green" type="button">+ Note</button>
      <button id="headerUploadFileButton" class="btn btn-ghost" type="button">Upload</button>
      <?php endif; ?>
      <div style="position:relative;">
        <button id="userBadge" class="btn btn-ghost" type="button" style="gap:6px;">
          <div class="avatar" style="width:26px;height:26px;font-size:11px;" id="userBadgeAvatar">T</div>
          <span id="userBadgeLabel">Workspace</span>
        </button>
        <div class="dropdown-menu" id="userMenu">
          <button class="dropdown-item" id="themeToggleButton" type="button">Toggle Theme</button>
          <button class="dropdown-item" id="logoutButton" type="button">Logout</button>
          <button class="dropdown-item danger" id="removeConfigButton" type="button">Remove Config</button>
        </div>
      </div>
    </div>
  </header>

  <!-- Page -->
  <main class="page-content">

    <!-- Page header -->
    <?php if ($currentPage !== 'settings'): ?>
    <div class="page-hd">
      <div class="page-hd-row">
        <h1><?= htmlspecialchars($activeMeta['title'], ENT_QUOTES, 'UTF-8') ?></h1>
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
          <?php if ($currentPage === 'files'): ?>
          <select id="fileSortSelect" class="sort-select">
            <option value="newest">Newest first</option>
            <option value="oldest">Oldest first</option>
            <option value="size_desc">Largest first</option>
            <option value="size_asc">Smallest first</option>
          </select>
          <?php endif; ?>
          <span id="feedCount" class="count-pill"></span>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <!-- Feed -->
    <?php if ($currentPage === 'feed'): ?>
    <!-- Compact action bar -->
    <div class="card" style="padding:14px 16px;">
      <div style="display:flex;align-items:center;gap:10px;">
        <div class="avatar" id="composerAvatar" style="flex-shrink:0">T</div>
        <button id="openNoteModal" type="button"
          style="flex:1;text-align:left;background:var(--surface2);border:1px solid var(--border);border-radius:12px;padding:10px 14px;font-size:14px;color:var(--muted);font-family:inherit;cursor:pointer;transition:border-color .15s,box-shadow .15s;"
          onmouseover="this.style.borderColor='var(--green)'" onmouseout="this.style.borderColor='var(--border)'">
          What are you saving today?
        </button>
      </div>
      <div style="display:flex;gap:8px;margin-top:10px;padding-top:10px;border-top:1px solid var(--border);">
        <button class="chip" id="attachImageButton" type="button">📷 Photo</button>
        <button class="chip" id="attachVideoButton" type="button">🎬 Video</button>
        <button class="chip" id="attachFileButton" type="button">📎 File</button>
        <input id="composerFileInput" type="file" multiple style="display:none;">
        <div id="uploadProgressWrap" class="progress-bar-wrap" style="display:none;flex:1;"><div id="uploadProgressBar" class="progress-bar"></div></div>
      </div>
      <p id="composerStatus" style="margin-top:6px;font-size:12px;color:var(--muted);"></p>
    </div>
    <!-- Posts -->
    <div id="feedList" style="display:flex;flex-direction:column;gap:12px;padding-top:12px;"></div>
    </div>


    <?php elseif ($currentPage === 'notes'): ?>
    <div id="notesLibrary" style="display:flex;flex-direction:column;gap:12px;"></div>

    <?php elseif ($currentPage === 'files'): ?>
    <div id="filesLibrary" style="display:flex;flex-direction:column;gap:12px;"></div>

    <?php elseif ($currentPage === 'favorites'): ?>
    <div id="favoritesList" style="display:flex;flex-direction:column;gap:12px;"></div>

    <?php else: ?>
    <!-- Settings -->
    <style>
    .settings-card { background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-card);box-shadow:var(--shadow);overflow:hidden;margin-bottom:16px; }
    .settings-card-hd { padding:16px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px; }
    .settings-card-hd-icon { width:34px;height:34px;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0; }
    .settings-card-hd-icon svg { width:18px;height:18px;stroke:#fff;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round; }
    .settings-card-hd h2 { font-size:14px;font-weight:700;color:var(--text); }
    .settings-card-hd p  { font-size:12px;color:var(--muted);margin-top:1px; }
    .settings-body { padding:18px 20px; }
    .settings-row { margin-bottom:14px; }
    .settings-row:last-child { margin-bottom:0; }
    .settings-hint { font-size:11px;color:var(--muted);margin-top:4px; }
    .settings-inline { display:flex;align-items:center;gap:8px;flex-wrap:wrap; }
    .badge-ok  { background:rgba(6,199,85,.1);color:var(--green);border:1px solid rgba(6,199,85,.25);border-radius:99px;padding:3px 10px;font-size:11px;font-weight:600; }
    .badge-err { background:rgba(239,68,68,.1);color:#ef4444;border:1px solid rgba(239,68,68,.25);border-radius:99px;padding:3px 10px;font-size:11px;font-weight:600; }
    .save-status { font-size:12px;color:var(--muted); }
    .divider-label { font-size:11px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--muted);margin-bottom:12px; }
    .danger-btn { background:rgba(239,68,68,.1);color:#ef4444;border:1px solid rgba(239,68,68,.25);border-radius:var(--radius-btn);padding:8px 18px;font-size:13px;font-weight:600;font-family:inherit;cursor:pointer;transition:all .15s; }
    .danger-btn:hover { background:rgba(239,68,68,.2); }
    </style>

    <!-- ① Bot & Storage config -->
    <div class="settings-card">
      <div class="settings-card-hd">
        <div class="settings-card-hd-icon" style="background:#2563eb;">
          <svg viewBox="0 0 24 24"><path d="M22.265 2.428a1.5 1.5 0 0 0-1.566-.32L2.264 9.355a1.5 1.5 0 0 0 .1 2.843l4.514 1.384 2.139 6.418a1 1 0 0 0 1.737.29l2.695-3.234 4.962 3.747a1.5 1.5 0 0 0 2.337-1.05l2-15a1.5 1.5 0 0 0-.483-1.325z" fill="white" stroke="none"/></svg>
        </div>
        <div>
          <h2>Telegram Configuration</h2>
          <p>Bot token and storage channel</p>
        </div>
        <span id="botConnectionBadge" style="margin-left:auto;font-size:11px;color:var(--muted);">Checking…</span>
      </div>
      <div class="settings-body">
        <div class="settings-row">
          <label class="settings-label" for="cfgBotToken">Bot Token</label>
          <input id="cfgBotToken" type="text" class="settings-input" placeholder="123456789:AABC…" autocomplete="off">
          <div class="settings-hint">Get your token from <a href="https://t.me/BotFather" target="_blank" style="color:var(--accent);">@BotFather</a> on Telegram.</div>
        </div>
        <div class="settings-row">
          <label class="settings-label" for="cfgChatId">Storage Chat ID</label>
          <input id="cfgChatId" type="text" class="settings-input" placeholder="-1001234567890">
          <div class="settings-hint">Numeric ID of the private channel or group where notes &amp; files are stored.</div>
        </div>
        <div class="settings-inline">
          <button class="btn btn-green" id="saveTelegramBtn" type="button">Save &amp; Verify</button>
          <span class="save-status" id="telegramSaveStatus"></span>
        </div>
      </div>
    </div>



    <!-- ③ Security -->
    <div class="settings-card">
      <div class="settings-card-hd">
        <div class="settings-card-hd-icon" style="background:#0891b2;">
          <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
        </div>
        <div>
          <h2>Security</h2>
          <p>Session and signing secrets</p>
        </div>
      </div>
      <div class="settings-body">
        <div class="settings-row">
          <label class="settings-label" for="cfgSessionSecret">Session Secret</label>
          <input id="cfgSessionSecret" type="text" class="settings-input" placeholder="long-random-secret" autocomplete="off">
          <div class="settings-hint">Used to sign sessions and download tokens. Change this if you believe it is compromised.</div>
        </div>
        <div class="settings-inline">
          <button class="btn btn-green" id="saveSecurityBtn" type="button">Save Secrets</button>
          <span class="save-status" id="securitySaveStatus"></span>
        </div>
      </div>
    </div>

    <!-- ④ Appearance -->
    <div class="settings-card">
      <div class="settings-card-hd">
        <div class="settings-card-hd-icon" style="background:#d97706;">
          <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="5"/><path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"/></svg>
        </div>
        <div>
          <h2>Appearance</h2>
          <p>Theme and workspace display</p>
        </div>
      </div>
      <div class="settings-body">
        <div class="settings-row">
          <div class="divider-label">Color theme</div>
          <div style="display:flex;gap:8px;">
            <button class="btn btn-ghost" id="themeLightBtn" type="button">☀️ Light</button>
            <button class="btn btn-ghost" id="themeDarkBtn" type="button">🌙 Dark</button>
          </div>
        </div>
        <div class="settings-row">
          <label class="settings-label" for="settingsWorkspaceName">Workspace name</label>
          <input id="settingsWorkspaceName" type="text" class="settings-input" placeholder="TeleNote Workspace">
        </div>
        <div class="settings-row">
          <label class="settings-label" for="settingsWorkspaceSubtitle">Subtitle</label>
          <input id="settingsWorkspaceSubtitle" type="text" class="settings-input" placeholder="My Telegram-backed notes">
        </div>
        <div class="settings-inline">
          <button class="btn btn-green" id="saveSettingsButton" type="button">Save Appearance</button>
          <span class="save-status" id="settingsStatus"></span>
        </div>
      </div>
    </div>


    <?php endif; ?>

  </main>
</div>
</div>

<!-- Bottom nav (mobile) -->
<nav class="bottom-nav">
  <?php foreach ($pageMeta as $page => $meta): ?>
  <a href="<?= htmlspecialchars(telenote_url('/dashboard.php?page=' . $page), ENT_QUOTES, 'UTF-8') ?>"
     class="bnav-item <?= $currentPage === $page ? 'active' : '' ?>">
    <svg viewBox="0 0 24 24"><path d="<?= $meta['icon'] ?>"/></svg>
    <?= htmlspecialchars($meta['title'], ENT_QUOTES, 'UTF-8') ?>
  </a>
  <?php endforeach; ?>
</nav>

<!-- Note editor modal -->
<div class="overlay" id="noteEditorModal">
  <div class="modal" style="max-width:720px;">
    <div class="modal-header">
      <h2 class="modal-title" id="noteEditorTitle">New note</h2>
      <button class="modal-close" id="closeNoteEditorButton" type="button">&times;</button>
    </div>
    <div class="modal-body" style="gap:10px;">
      <input id="noteTitle" type="text" maxlength="200" placeholder="Title (optional)…" class="input-field">

      <!-- Rich text toolbar -->
      <div id="rteToolbar" style="display:flex;flex-wrap:wrap;gap:4px;padding:6px;background:var(--surface2);border:1px solid var(--border);border-radius:10px 10px 0 0;border-bottom:none;">
        <button type="button" class="rte-btn" data-cmd="bold" title="Bold"><b>B</b></button>
        <button type="button" class="rte-btn" data-cmd="italic" title="Italic"><i>I</i></button>
        <button type="button" class="rte-btn" data-cmd="underline" title="Underline"><u>U</u></button>
        <div style="width:1px;background:var(--border);margin:0 2px;"></div>
        <button type="button" class="rte-btn" data-cmd="h1" title="Heading 1">H1</button>
        <button type="button" class="rte-btn" data-cmd="h2" title="Heading 2">H2</button>
        <button type="button" class="rte-btn" data-cmd="h3" title="Heading 3">H3</button>
        <div style="width:1px;background:var(--border);margin:0 2px;"></div>
        <button type="button" class="rte-btn" data-cmd="ul" title="Bullet list">&#8226; List</button>
        <button type="button" class="rte-btn" data-cmd="ol" title="Numbered list">1. List</button>
        <button type="button" class="rte-btn" data-cmd="blockquote" title="Quote">&ldquo;&rdquo;</button>
        <button type="button" class="rte-btn" data-cmd="code" title="Inline code">&lt;/&gt;</button>
        <button type="button" class="rte-btn" data-cmd="hr" title="Divider">―</button>
        <div style="margin-left:auto;display:flex;gap:4px;">
          <button type="button" class="rte-btn" id="rtePreviewToggle" title="Toggle preview">👁 Preview</button>
        </div>
      </div>

      <!-- Editable content area -->
      <div id="rteEditor"
        contenteditable="true"
        spellcheck="true"
        style="min-height:220px;max-height:380px;overflow-y:auto;background:var(--surface2);border:1px solid var(--border);border-radius:0 0 10px 10px;padding:14px 16px;font-size:14px;line-height:1.7;color:var(--text);outline:none;font-family:inherit;"
      ></div>

      <!-- Live preview (hidden by default) -->
      <div id="rtePreviewBox" style="display:none;min-height:120px;max-height:280px;overflow-y:auto;background:var(--surface2);border:1px solid var(--border);border-radius:10px;padding:14px 16px;">
        <div class="md-preview" id="rtePreviewContent"></div>
      </div>

      <!-- Meta row -->
      <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
        <input id="noteTags" type="text" placeholder="Tags: work, idea" class="input-field" style="flex:1;min-width:120px;">
        <input id="noteFolder" type="text" placeholder="Folder" class="input-field" style="flex:1;min-width:100px;">
        <label style="display:flex;align-items:center;gap:6px;font-size:13px;color:var(--text);white-space:nowrap;cursor:pointer;">
          <input id="noteFavorite" type="checkbox" style="accent-color:var(--green);"> Favorite
        </label>
      </div>
    </div>
    <div class="modal-footer">
      <form id="noteEditorForm" style="display:contents;">
        <input type="hidden" id="noteContent">
        <button type="submit" class="btn btn-green">Save Note</button>
      </form>
      <button type="button" class="btn btn-ghost" id="closeNoteEditorButton2">Cancel</button>
      <span id="noteStatus" style="font-size:13px;color:var(--muted);"></span>
    </div>
  </div>
</div>

<!-- File preview modal -->
<div class="overlay" id="previewModal">
  <div class="modal">
    <div class="modal-header">
      <div>
        <p class="modal-title" id="previewTitle">Preview</p>
        <p style="font-size:12px;color:var(--muted);margin-top:2px;" id="previewMeta"></p>
      </div>
      <button class="modal-close" id="closePreviewButton" type="button">×</button>
    </div>
    <div class="modal-body" id="previewBody"></div>
  </div>
</div>

<!-- Upload modal -->
<div class="overlay" id="uploadModal">
  <div class="modal" style="max-width:560px;">
    <div class="modal-header">
      <h2 class="modal-title" id="uploadModalTitle">Upload files</h2>
      <button class="modal-close" id="closeUploadModalButton" type="button">&times;</button>
    </div>
    <div class="modal-body" style="gap:14px;">
      <!-- File preview thumbnails -->
      <div id="uploadPreviewGrid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(80px,1fr));gap:8px;"></div>
      <!-- Caption / title -->
      <div class="input-group">
        <label class="input-label" for="uploadCaption">Caption <span style="font-weight:400;color:var(--muted);">(optional)</span></label>
        <input id="uploadCaption" type="text" maxlength="1024"
               placeholder="Add a caption or title for these files…"
               class="input-field">
      </div>
      <!-- Status -->
      <p id="uploadModalStatus" style="font-size:12px;color:var(--muted);min-height:16px;"></p>
      <!-- Progress -->
      <div id="uploadModalProgressWrap" class="progress-bar-wrap" style="display:none;">
        <div id="uploadModalProgressBar" class="progress-bar"></div>
      </div>
    </div>
    <div class="modal-footer">
      <button id="uploadModalSubmitButton" type="button" class="btn btn-green">Upload</button>
      <button id="uploadModalCancelButton" type="button" class="btn btn-ghost">Cancel</button>
    </div>
  </div>
</div>


<!-- Toast container -->
<div id="toastContainer"></div>

<script>
window.TELENOTE_PAGE          = 'dashboard';
window.TELENOTE_DASHBOARD_PAGE = <?= json_encode($currentPage, JSON_UNESCAPED_SLASHES) ?>;
window.TELENOTE_API_URL       = <?= json_encode(telenote_url('/api.php'), JSON_UNESCAPED_SLASHES) ?>;
window.TELENOTE_HOME_URL      = <?= json_encode(telenote_url('/index.php'), JSON_UNESCAPED_SLASHES) ?>;
window.TELENOTE_DASHBOARD_URL = <?= json_encode(telenote_url('/dashboard.php'), JSON_UNESCAPED_SLASHES) ?>;
window.TELENOTE_USER          = <?= json_encode($user, JSON_UNESCAPED_SLASHES) ?>;
</script>

<?php if ($currentPage === 'settings'): ?>
<script>
/* Settings page — inline because it only runs on this page */
(function () {
  const API = window.TELENOTE_API_URL;
  function sUrl(action) {
    const u = new URL(API, location.origin);
    u.searchParams.set('action', action);
    return u.toString();
  }
  function setStatus(id, msg, ok = null) {
    const el = document.getElementById(id);
    if (!el) return;
    el.textContent = msg;
    el.style.color = ok === true ? 'var(--green)' : ok === false ? '#ef4444' : 'var(--muted)';
  }
  function setBadge(id, text, ok) {
    const el = document.getElementById(id);
    if (!el) return;
    el.textContent = text;
    el.className = ok ? 'badge-ok' : 'badge-err';
  }

  async function loadConfig() {
    try {
      const r = await fetch(sUrl('get-config'), { credentials: 'same-origin' });
      const d = await r.json();
      if (d.bot_token)      document.getElementById('cfgBotToken').value      = d.bot_token;
      if (d.chat_id)        document.getElementById('cfgChatId').value        = d.chat_id;
      if (d.session_secret) document.getElementById('cfgSessionSecret').value = d.session_secret;
    } catch (e) { console.warn('loadConfig failed', e); }
  }

  async function checkBotConnection() {
    try {
      const r = await fetch(sUrl('system-status'), { credentials: 'same-origin' });
      const d = await r.json();
      setBadge('botConnectionBadge', d.bot?.username ? '✓ @' + d.bot.username : '✗ Not connected', !!d.bot?.username);
    } catch { setBadge('botConnectionBadge', '✗ Error', false); }
  }

  document.getElementById('saveTelegramBtn')?.addEventListener('click', async () => {
    const btn = document.getElementById('saveTelegramBtn');
    btn.disabled = true;
    setStatus('telegramSaveStatus', 'Saving…');
    try {
      const r = await fetch(sUrl('save-config'), {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          bot_token: document.getElementById('cfgBotToken').value.trim(),
          chat_id:   document.getElementById('cfgChatId').value.trim(),
        }),
      });
      const d = await r.json();
      if (!r.ok || d.error) throw new Error(d.error || 'Save failed');
      setStatus('telegramSaveStatus', d.bot_username ? '✓ Connected to @' + d.bot_username : '✓ Saved', true);
      checkBotConnection();
    } catch (e) {
      setStatus('telegramSaveStatus', '✗ ' + e.message, false);
    } finally {
      btn.disabled = false;
    }
  });

  document.getElementById('saveSecurityBtn')?.addEventListener('click', async () => {
    const btn = document.getElementById('saveSecurityBtn');
    btn.disabled = true;
    setStatus('securitySaveStatus', 'Saving…');
    try {
      const r = await fetch(sUrl('save-config'), {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ session_secret: document.getElementById('cfgSessionSecret').value.trim() }),
      });
      const d = await r.json();
      if (!r.ok || d.error) throw new Error(d.error || 'Save failed');
      setStatus('securitySaveStatus', '✓ Secrets saved', true);
    } catch (e) {
      setStatus('securitySaveStatus', '✗ ' + e.message, false);
    } finally {
      btn.disabled = false;
    }
  });

  loadConfig();
  checkBotConnection();
})();
</script>
<?php endif; ?>

<script src="<?= htmlspecialchars(telenote_url('/assets/app.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
</body>
</html>
