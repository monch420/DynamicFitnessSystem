@extends('layouts.app')
@section('title', 'Front Desk Kiosk — Dynamic Workout')
@push('head')
<style>
.kiosk-shell{min-height:100vh;background:radial-gradient(ellipse at 12% 0,rgba(239,68,68,.1),transparent 34%),radial-gradient(ellipse at 90% 100%,rgba(34,197,94,.08),transparent 36%),#0a0c0f}
.kiosk-wrap{max-width:1100px}
.kiosk-heading{font-size:clamp(2.5rem,7vw,4.6rem);line-height:1}
.kiosk-panel{background:linear-gradient(145deg,#181d24,#12161c);border:1px solid #29313a;border-radius:22px;box-shadow:0 20px 60px rgba(0,0,0,.22)}
.scanner-frame{position:relative;min-height:340px;overflow:hidden;border:1px solid #29313a;border-radius:16px;background:#050607}
.scanner-frame video{display:block;width:100%;height:100%;min-height:340px;max-height:540px;object-fit:cover}
.scanner-placeholder{position:absolute;inset:0;display:grid;place-content:center;text-align:center;padding:1.5rem;color:#9aa4b2}
.scanner-placeholder[hidden]{display:none}
.kiosk-result{border:1px solid #29313a;border-radius:16px;padding:1.15rem 1.3rem;background:#12161c}
.kiosk-result.success{border-color:rgba(34,197,94,.55);background:rgba(34,197,94,.09)}
.kiosk-result.warning{border-color:rgba(245,158,11,.62);background:rgba(245,158,11,.1)}
.kiosk-result.error{border-color:rgba(239,68,68,.62);background:rgba(239,68,68,.09)}
.kiosk-result-title{font-family:'Barlow Condensed',sans-serif;font-size:1.6rem;font-weight:800}
.kiosk-result-member{font-size:1.25rem;font-weight:700;color:#f8fafc}
.kiosk-notice{max-width:560px}
@media(max-width:767.98px){.kiosk-shell{padding-top:1.25rem!important;padding-bottom:1.25rem!important}.scanner-frame,.scanner-frame video{min-height:250px}}
</style>
@endpush
@section('content')
<main class="kiosk-shell d-flex align-items-center py-4 py-lg-5">
  <div class="container kiosk-wrap">
    @if(!$kioskAuthorized)
      <section class="kiosk-panel kiosk-notice p-4 p-md-5 mx-auto text-center">
        <img src="{{ asset('assets/images/logo.jpg') }}" alt="Dynamic Workout" width="82" height="82" class="rounded-circle mb-4">
        <div class="section-kicker">Front desk · Kiosk mode</div>
        <h1 class="athletic display-4 mt-2">Kiosk is locked.</h1>
        <p class="text-muted2 mb-0">
          @if(config('app.admin_auth_enabled'))
            Sign in to the Admin Dashboard and tap <strong class="text-light">Enter Kiosk</strong> to authorize this device.
          @else
            Open the Admin Dashboard and tap <strong class="text-light">Enter Kiosk</strong> to authorize this device.
          @endif
        </p>
      </section>
    @else
      <section data-kiosk data-member-url="{{ route('kiosk.member-check-in') }}">
        <header class="d-flex justify-content-between align-items-center gap-3 mb-4">
          <div class="d-flex align-items-center gap-3">
            <img src="{{ asset('assets/images/logo.jpg') }}" alt="" width="58" height="58" class="rounded-circle">
            <div><div class="section-kicker">Dynamic Workout Fitness Center</div><div class="small text-muted2">Front desk · Calabuso, Biñan</div></div>
          </div>
          <button id="fullscreenToggle" type="button" class="btn btn-outline-light"><i class="bi bi-fullscreen me-1"></i>Fullscreen</button>
        </header>

        <div class="text-center mb-4 mb-lg-5">
          <div class="live-status"><i class="bi bi-circle-fill me-1" style="font-size:.48rem"></i>FRONT DESK KIOSK</div>
          <h1 class="athletic kiosk-heading mt-3 mb-2">Member check-in</h1>
          <p class="text-muted2 mb-0">Scan a member QR pass to check in.</p>
        </div>

        <div class="kiosk-panel p-3 p-md-4">
          <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
            <div><div class="section-kicker">QR scanner</div><h2 class="athletic h3 mb-0 mt-1">Ready to scan</h2></div>
            <button id="startScanner" type="button" class="btn btn-lime btn-lg px-4"><i class="bi bi-camera me-2"></i>Start scanner</button>
          </div>
          <div class="scanner-frame">
            <video id="scannerVideo" playsinline muted></video>
            <div id="scannerPlaceholder" class="scanner-placeholder">
              <div><i class="bi bi-qr-code-scan display-4 d-block mb-2"></i><strong>Camera is off</strong><div class="small mt-1">Tap Start scanner to allow camera access.</div></div>
            </div>
          </div>
          <p id="cameraStatus" class="small text-muted2 mt-3 mb-0" aria-live="polite">Camera permission is requested only after you tap Start scanner.</p>
        </div>

        <div id="kioskResult" class="kiosk-result mt-4" role="status" aria-live="polite" hidden>
          <div class="section-kicker">Scan result</div>
          <div id="kioskResultTitle" class="kiosk-result-title"></div>
          <div id="kioskResultMember" class="kiosk-result-member"></div>
          <div id="kioskResultMessage" class="text-muted2"></div>
        </div>
        <div class="text-center mt-4 small text-muted2"><i class="bi bi-geo-alt me-1"></i>2nd Floor, Izekiah Building · Above 7-Eleven · Calabuso, Biñan</div>
      </section>
      @push('scripts')
        @vite('resources/js/kiosk.js')
      @endpush
    @endif
  </div>
</main>
@endsection
