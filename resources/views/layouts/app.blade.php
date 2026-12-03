<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'Dynamic Workout')</title>
<meta name="description" content="@yield('description', 'Beginner-friendly & complete fitness gym in Calabuso, Biñan, Laguna.')">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@500;600;700;800;900&family=JetBrains+Mono:wght@400;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--dw-bg:#0a0c0f;--dw-card:#12161c;--dw-card-raised:#181d24;--dw-line:#29313a;--dw-red:#ef4444;--dw-red-deep:#dc2626;--dw-green:#22c55e;--dw-green-deep:#16a34a;--dw-muted:#9aa4b2;--dw-white:#f8fafc}
[data-bs-theme=dark]{--bs-body-bg:var(--dw-bg);--bs-body-color:#e6e9ee;--bs-border-color:var(--dw-line)}
html{scroll-behavior:smooth;scroll-padding-top:82px}
body{background:var(--dw-bg);font-family:'Plus Jakarta Sans',sans-serif;scroll-behavior:smooth}
h1,h2,h3,h4,.athletic{font-family:'Barlow Condensed',sans-serif;font-weight:800;letter-spacing:.015em;text-transform:uppercase}
.metric,.price,.mono{font-family:'JetBrains Mono',monospace}
.text-lime{color:var(--dw-green)!important}.text-orange{color:var(--dw-red)!important}.text-muted2{color:var(--dw-muted)}
.section-kicker{font-family:'JetBrains Mono',monospace;color:var(--dw-green);font-size:.72rem;letter-spacing:.15em;text-transform:uppercase}
.live-status{font-size:.7rem;letter-spacing:.07em;color:#bbf7d0;background:rgba(34,197,94,.12);border:1px solid rgba(34,197,94,.28);padding:.38rem .62rem;border-radius:99px;white-space:nowrap}
.filter-pill{display:inline-flex;align-items:center;border:1px solid var(--dw-line);background:#12161c;color:#cbd5e1;border-radius:99px;padding:.5rem .85rem;font-weight:700;font-size:.82rem}
.filter-pill.active,.filter-pill:hover{background:var(--dw-green);border-color:var(--dw-green);color:#07110a}
.btn-lime{background:var(--dw-green);color:#07110a;font-weight:800;border:0}
.btn-lime:hover{background:var(--dw-green-deep);color:#fff}
.btn-orange{background:var(--dw-red);color:#fff;font-weight:800;border:0}
.btn-orange:hover{background:var(--dw-red-deep);color:#fff}
.btn-outline-lime{border:1px solid var(--dw-green);color:var(--dw-green);font-weight:700}
.btn-outline-lime:hover{background:var(--dw-green);color:#07110a}
.dw-card{background:linear-gradient(145deg,var(--dw-card-raised),var(--dw-card));border:1px solid var(--dw-line);border-radius:18px;box-shadow:0 16px 38px rgba(0,0,0,.16)}
.dw-card:hover{border-color:rgba(34,197,94,.42)}
.form-control,.form-select{background:#10141a;border-color:var(--dw-line);color:var(--dw-white)}
.form-control:focus,.form-select:focus{border-color:var(--dw-green);box-shadow:0 0 0 .2rem rgba(34,197,94,.15);background:#10141a;color:var(--dw-white)}
.form-control::placeholder{color:#7d8794}.form-select option{background:#10141a}
.reveal{opacity:0;transform:translateY(18px);transition:opacity .55s ease,transform .55s ease}
.reveal.is-visible{opacity:1;transform:none}
@media(prefers-reduced-motion:reduce){*,*::before,*::after{scroll-behavior:auto!important;transition:none!important}.reveal{opacity:1;transform:none}}
</style>
@stack('head')
</head>
<body>
@yield('content')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded',()=>{const items=document.querySelectorAll('.reveal');if(!('IntersectionObserver'in window)){items.forEach(el=>el.classList.add('is-visible'));return}const observer=new IntersectionObserver(entries=>entries.forEach(entry=>{if(entry.isIntersecting){entry.target.classList.add('is-visible');observer.unobserve(entry.target)}}),{threshold:.12});items.forEach(el=>observer.observe(el))});
</script>
@stack('scripts')
</body>
</html>
