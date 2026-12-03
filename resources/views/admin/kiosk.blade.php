@extends('layouts.app')
@section('title', 'Front Desk Kiosk — Dynamic Workout')
@push('head')
<style>
.kiosk-shell{min-height:100vh;background:radial-gradient(ellipse at 12% 0,rgba(239,68,68,.12),transparent 34%),radial-gradient(ellipse at 90% 100%,rgba(34,197,94,.1),transparent 36%),#0a0c0f}
.kiosk-wrap{max-width:1080px}
.kiosk-heading{font-size:clamp(2.8rem,8vw,5.8rem);line-height:.9}
.kiosk-button{min-height:76px;font-family:'Barlow Condensed',sans-serif;font-size:1.55rem;font-weight:800;text-transform:uppercase;letter-spacing:.04em}
.kiosk-panel{background:linear-gradient(145deg,#181d24,#12161c);border:1px solid #29313a;border-radius:22px;box-shadow:0 20px 60px rgba(0,0,0,.26)}
.scanner-frame{position:relative;min-height:260px;overflow:hidden;border:1px solid #29313a;border-radius:16px;background:#050607}
.scanner-frame video{display:block;width:100%;height:100%;min-height:260px;max-height:430px;object-fit:cover}
.scanner-placeholder{position:absolute;inset:0;display:grid;place-content:center;text-align:center;padding:1.5rem;color:#9aa4b2}
.scanner-placeholder[hidden]{display:none}
.scanner-frame video:not([src])+.scanner-placeholder{display:grid}
.kiosk-result{border:1px solid #29313a;border-radius:14px;padding:1rem 1.15rem;background:#12161c}
.kiosk-result.success{border-color:rgba(34,197,94,.55);background:rgba(34,197,94,.09)}
.kiosk-result.warning{border-color:rgba(245,158,11,.62);background:rgba(245,158,11,.1)}
.kiosk-result.error{border-color:rgba(239,68,68,.62);background:rgba(239,68,68,.09)}
.kiosk-result-title{font-family:'Barlow Condensed',sans-serif;font-size:1.55rem;font-weight:800;text-transform:uppercase}
.kiosk-action{min-height:72px;font-size:1.1rem;font-weight:800}
.kiosk-lock{max-width:500px}
@media(max-width:767.98px){.kiosk-shell{padding-top:1.25rem!important;padding-bottom:1.25rem!important}.scanner-frame,.scanner-frame video{min-height:220px}.kiosk-button{min-height:66px}.kiosk-lock{padding:1.5rem!important}}
</style>
@endpush
@section('content')
<main class="kiosk-shell d-flex align-items-center py-4 py-lg-5">
  <div class="container kiosk-wrap">
    @if(!$kioskUnlocked)
      <section class="kiosk-panel kiosk-lock p-4 p-md-5 mx-auto text-center">
        <img src="{{ asset('assets/images/logo.jpg') }}" alt="Dynamic Workout" width="82" height="82" class="rounded-circle mb-4">
        <div class="section-kicker">Front desk · Secure access</div>
        <h1 class="athletic display-4 mt-2">Unlock kiosk.</h1>
        <p class="text-muted2 mb-4">Enter the kiosk-only PIN to start the member scanner and check-in log.</p>
        @if(!$kioskConfigured)
          <div class="alert alert-warning text-start" role="alert">Kiosk access is not configured. Ask the owner to set <code>KIOSK_PIN</code> (at least 8 characters) in the server environment.</div>
        @endif
        @if($errors->any())<div class="alert alert-danger text-start" role="alert">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('kiosk.unlock') }}" class="text-start">
          @csrf
          <label for="kioskPin" class="form-label fw-bold">Kiosk PIN</label>
          <input id="kioskPin" name="pin" type="password" class="form-control form-control-lg mono" autocomplete="current-password" inputmode="numeric" required maxlength="128" @disabled(!$kioskConfigured)>
          <button type="submit" class="btn btn-lime btn-lg w-100 mt-3" @disabled(!$kioskConfigured)>Unlock front desk</button>
        </form>
        <p class="small text-muted2 mt-4 mb-0">This kiosk has no staff navigation or member directory.</p>
      </section>
    @else
      <section data-kiosk
        data-member-url="{{ route('kiosk.member-check-in') }}"
        data-visitor-url="{{ route('kiosk.visitor-check-in') }}">
        <header class="d-flex justify-content-between align-items-center gap-3 mb-4">
          <div class="d-flex align-items-center gap-3">
            <img src="{{ asset('assets/images/logo.jpg') }}" alt="" width="58" height="58" class="rounded-circle">
            <div><div class="section-kicker">Dynamic Workout Fitness Center</div><div class="small text-muted2">Front desk · Calabuso, Biñan</div></div>
          </div>
          <form method="POST" action="{{ route('kiosk.lock') }}">
            @csrf
            <button type="submit" class="btn btn-outline-light"><i class="bi bi-lock me-1"></i>Lock kiosk</button>
          </form>
        </header>

        <div class="text-center mb-4 mb-lg-5">
          <div class="live-status"><i class="bi bi-circle-fill me-1" style="font-size:.48rem"></i>FRONT DESK KIOSK</div>
          <h1 class="athletic kiosk-heading mt-3 mb-2">Scan in.<br><span class="text-lime">Get moving.</span></h1>
          <p class="text-muted2 mb-0">Scan a member QR pass or use a quick day-pass action.</p>
        </div>

        <div class="row g-4 align-items-stretch">
          <div class="col-lg-7">
            <div class="kiosk-panel p-3 p-md-4 h-100">
              <div class="d-flex justify-content-between align-items-center gap-3 mb-3">
                <div><div class="section-kicker">Member check-in</div><h2 class="athletic h3 mb-0 mt-1">QR scanner</h2></div>
                <button id="startScanner" type="button" class="btn btn-lime btn-lg"><i class="bi bi-camera me-2"></i>Start scanner</button>
              </div>
              <div class="scanner-frame">
                <video id="scannerVideo" playsinline muted></video>
                <div id="scannerPlaceholder" class="scanner-placeholder">
                  <div><i class="bi bi-qr-code-scan display-4 d-block mb-2"></i><strong>Camera is off</strong><div class="small mt-1">Tap Start scanner to allow camera access.</div></div>
                </div>
              </div>
              <p id="cameraStatus" class="small text-muted2 mt-2 mb-3" aria-live="polite">Camera permission is requested only after you tap Start scanner.</p>
              <form id="manualMemberForm" class="row g-2 align-items-end">
                <div class="col">
                  <label for="memberCode" class="form-label fw-bold">Manual member code</label>
                  <input id="memberCode" name="member_code" class="form-control form-control-lg mono text-uppercase" placeholder="DWF…" autocomplete="off" maxlength="24" required>
                </div>
                <div class="col-auto"><button type="submit" class="btn btn-outline-lime btn-lg"><i class="bi bi-check2-circle me-1"></i>Check in</button></div>
              </form>
            </div>
          </div>

          <div class="col-lg-5">
            <div class="kiosk-panel p-3 p-md-4 h-100">
              <div class="section-kicker">Quick entry</div>
              <h2 class="athletic h3 mt-1 mb-3">Day passes</h2>
              <label for="visitorName" class="form-label small text-muted2">Visitor name (optional)</label>
              <input id="visitorName" class="form-control mb-3" maxlength="120" placeholder="Name">
              <div class="d-grid gap-2">
                <button type="button" class="btn btn-orange kiosk-action" data-visitor-type="walk_in">Walk-In <span class="mono">₱100</span></button>
                <button type="button" class="btn btn-lime kiosk-action" data-visitor-type="student">Student <span class="mono">₱80</span></button>
                <button type="button" class="btn btn-outline-lime kiosk-action" data-visitor-type="free_pass">1-Day Free Pass</button>
              </div>
              <p class="small text-muted2 mt-3 mb-0">Each action records today's visit and collection.</p>
            </div>
          </div>
        </div>

        <div id="kioskResult" class="kiosk-result mt-4" role="status" aria-live="polite" hidden>
          <div id="kioskResultTitle" class="kiosk-result-title"></div>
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
