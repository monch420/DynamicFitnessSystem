@extends('layouts.app')
@section('title', ($s['gym_name'] ?? 'Dynamic Workout') . ' — Train Strong in Calabuso, Biñan')
@php
  $phone = $s['phone'] ?? '0917 773 2760';
  $tel = preg_replace('/\D+/', '', $phone);
  $mapsUrl = $s['maps_url'] ?? 'https://www.google.com/maps/search/?api=1&query=Izekiah+Building+Santo+Tomas+Calabuso+Binan+Laguna';
  $messengerUrl = $s['messenger_url'] ?? '';
  $scheduleData = ['weeklySchedule' => $weeklySchedule, 'hoursLines' => $hoursLines];
@endphp
@push('head')
<style>
.promo{background:linear-gradient(100deg,#dc2626 0%,#b91c1c 46%,#15803d 100%);color:white;font-weight:700;font-size:.82rem;letter-spacing:.025em}
.navbar{background:rgba(10,12,15,.9);backdrop-filter:blur(16px);border-bottom:1px solid rgba(255,255,255,.08)}
.navbar-brand{font-family:'Barlow Condensed',sans-serif;font-size:1.28rem;letter-spacing:.03em;text-transform:uppercase}
.navbar .nav-link{color:#c6cbd2}.navbar .nav-link:hover{color:var(--dw-green)}
.live-status-button{cursor:pointer;display:inline-flex;align-items:center;gap:.45rem;font:inherit;font-size:.76rem;letter-spacing:.03em}
.live-status-button.closed{color:#fecaca;background:rgba(239,68,68,.1);border-color:rgba(239,68,68,.25)}
.live-status-button:hover{filter:brightness(1.12)}
.schedule-menu{width:min(360px,calc(100vw - 2rem));max-height:calc(100vh - 7rem);overflow:auto;background:#12161c;border:1px solid var(--dw-line);border-radius:16px;box-shadow:0 18px 48px rgba(0,0,0,.4)}
.schedule-menu .dropdown-header{color:#f8fafc;font-size:1rem;font-weight:700}
.schedule-menu .schedule-day{display:flex;justify-content:space-between;gap:1rem;padding:.45rem .6rem;border-radius:8px;color:#cbd5e1}
.schedule-menu .schedule-day.is-today{background:rgba(34,197,94,.12);color:#bbf7d0;font-weight:700}
.schedule-menu .schedule-day.is-today::after{content:"Today";font-size:.72rem;color:var(--dw-green)}
.schedule-menu .schedule-day.is-today span:last-of-type{margin-left:auto}
.schedule-menu .schedule-live{color:#bbf7d0}
.schedule-menu .schedule-live.closed{color:#fecaca}
.price-card{transition:border-color .2s ease,box-shadow .2s ease}
.price-card.selected{border-color:var(--dw-green);box-shadow:0 0 0 2px rgba(34,197,94,.22),0 16px 40px rgba(0,0,0,.24)}
.selected-plan-summary{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:.8rem 1rem;margin-bottom:1.25rem;border:1px solid rgba(34,197,94,.38);border-radius:12px;background:rgba(34,197,94,.08)}
.selected-plan-summary .plan-summary-price{color:#bbf7d0;white-space:nowrap}
.selected-plan-summary .btn{flex-shrink:0}
.hero{min-height:630px;display:flex;align-items:center;position:relative;overflow:hidden;padding:7rem 0 5rem;background:linear-gradient(90deg,rgba(8,10,12,.94) 0%,rgba(8,10,12,.76) 45%,rgba(8,10,12,.34) 100%),linear-gradient(0deg,#0a0c0f 0%,transparent 25%,rgba(0,0,0,.2) 100%),url('{{ asset('assets/images/hero-gym.jpg') }}') center 43%/cover}
.hero:after{content:"";position:absolute;inset:auto 0 0;height:5px;background:linear-gradient(90deg,var(--dw-red) 0 45%,#20242a 45% 54%,var(--dw-green) 54%)}
.hero-content{position:relative;z-index:1}.hero h1{font-size:clamp(3.2rem,8vw,6.6rem);line-height:.91;max-width:780px}.hero h1 span{display:block;color:var(--dw-green)}.hero-kicker{color:#fecaca;letter-spacing:.16em;font-size:.74rem;font-weight:800}
.hero-proof{display:flex;flex-wrap:wrap;gap:.55rem;margin-top:1.8rem}.proof-chip{background:rgba(15,19,23,.78);border:1px solid rgba(255,255,255,.13);padding:.56rem .78rem;border-radius:10px;font-size:.8rem;color:#e5e7eb}
.proof-chip strong{font-family:'JetBrains Mono',monospace;color:#86efac}
section{padding:5.25rem 0;position:relative}.section-title{font-size:clamp(2.4rem,5vw,3.8rem);line-height:.95}.section-intro{max-width:640px;margin-inline:auto}
.dw-card{transition:transform .24s ease,border-color .24s ease,box-shadow .24s ease}.dw-card:hover{transform:translateY(-4px);box-shadow:0 20px 46px rgba(0,0,0,.28)}
.icon-bubble{width:52px;height:52px;border-radius:14px;background:rgba(34,197,94,.1);color:var(--dw-green);display:grid;place-items:center;font-size:1.4rem}
.facility-card{height:345px;position:relative;overflow:hidden;border-radius:18px;border:1px solid var(--dw-line);cursor:zoom-in;background:#101419}
.facility-card img{width:100%;height:100%;object-fit:cover;transition:transform .55s ease;filter:saturate(.88)}
.facility-card:hover img{transform:scale(1.055)}
.facility-card:after{content:"";position:absolute;inset:30% 0 0;background:linear-gradient(transparent,rgba(5,8,10,.94))}
.facility-copy{position:absolute;z-index:1;left:1.15rem;right:1.15rem;bottom:1.1rem}
.facility-copy small{color:#86efac;text-transform:uppercase;letter-spacing:.12em;font-size:.68rem}
.facility-copy h3{margin:.25rem 0;font-size:1.65rem}
.rate-wrap{background:radial-gradient(ellipse at 8% 12%,rgba(239,68,68,.08),transparent 30%),radial-gradient(ellipse at 90% 80%,rgba(34,197,94,.08),transparent 28%),#0d1014}
.price-card{position:relative;height:100%}.price-card.popular{border-color:rgba(34,197,94,.72);box-shadow:0 0 38px rgba(34,197,94,.1)}
.badge-pop{position:absolute;top:-12px;left:50%;transform:translateX(-50%);background:var(--dw-green);color:#07110a;font-weight:900;font-size:.68rem;letter-spacing:.08em;padding:.35rem .85rem;border-radius:99px;white-space:nowrap}
.price{font-size:2rem;color:#86efac}.coach-mark{width:60px;height:60px;display:grid;place-items:center;background:linear-gradient(135deg,#dc2626,#166534);border-radius:18px;font-family:'Barlow Condensed',sans-serif;font-size:1.65rem;font-weight:800}
.accordion-item{background:#12161c;border-color:var(--dw-line);color:#e2e8f0}.accordion-button{background:#12161c;color:#f8fafc;font-weight:700}.accordion-button:not(.collapsed){background:#181d24;color:#86efac;box-shadow:none}.accordion-button:focus{box-shadow:0 0 0 .2rem rgba(34,197,94,.13)}
.map-card{height:100%;min-height:310px;overflow:hidden;border:1px solid var(--dw-line);border-radius:18px}.map-card iframe{width:100%;height:100%;min-height:310px;border:0;filter:grayscale(.45) contrast(1.05)}
.rating-badge{display:inline-flex;align-items:center;gap:.55rem;background:#181d24;border:1px solid var(--dw-line);padding:.58rem .85rem;border-radius:12px}
.rating-badge .stars{color:#fbbf24}
footer{border-top:1px solid var(--dw-line);background:#080a0c}
.mobile-cta{display:none}
#claim{scroll-margin-top:96px}
@media(max-width:767.98px){.hero{min-height:650px;padding:5.5rem 0 4rem;background-position:58% center}.hero h1{font-size:clamp(3rem,15vw,5rem)}section{padding:4rem 0}.facility-card{height:265px}.mobile-cta{display:flex;position:fixed;z-index:1030;bottom:0;left:0;right:0;gap:.55rem;padding:.65rem .75rem calc(.65rem + env(safe-area-inset-bottom));background:rgba(10,12,15,.96);border-top:1px solid var(--dw-line);backdrop-filter:blur(14px)}body{padding-bottom:72px}}
</style>
@endpush
@section('content')

@if(($s['promo_enabled'] ?? '0') === '1' && !empty($s['promo_text']))
<div class="promo text-center py-2 px-3"><i class="bi bi-lightning-charge-fill me-1"></i>{{ $s['promo_text'] }}</div>
@endif

<nav class="navbar navbar-expand-lg sticky-top">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center gap-2" href="#top"><img src="{{ asset('assets/images/logo.jpg') }}" alt="Dynamic Workout Fitness Center" width="38" height="38" class="rounded-circle"> <span>{{ $s['gym_name'] ?? 'Dynamic Workout' }}</span></a>
    <button class="navbar-toggler border-secondary" data-bs-toggle="collapse" data-bs-target="#nav" aria-label="Toggle navigation"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav mx-auto">
        <li class="nav-item"><a class="nav-link" href="#gym">The Gym</a></li><li class="nav-item"><a class="nav-link" href="#rates">Rates</a></li><li class="nav-item"><a class="nav-link" href="#coaches">Coaches</a></li><li class="nav-item"><a class="nav-link" href="#location">Find Us</a></li>
      </ul>
      <div class="d-flex align-items-center gap-2 flex-wrap py-2 py-lg-0">
        <div class="dropdown">
          <button id="openingStatusButton" class="live-status live-status-button {{ $isOpen ? '' : 'closed' }}" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-controls="scheduleMenu">
            <i class="bi bi-clock-history" aria-hidden="true"></i><span id="openingStatusText" aria-live="polite">{{ $openingStatus }}</span><i class="bi bi-chevron-down small" aria-hidden="true"></i>
          </button>
          <div id="scheduleMenu" class="dropdown-menu dropdown-menu-end schedule-menu p-3" aria-labelledby="openingStatusButton">
            <div class="dropdown-header px-0 pt-0">Gym hours &amp; location</div>
            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
              <div><div class="small text-muted2">Live status</div><strong id="scheduleStatusText" class="schedule-live {{ $isOpen ? '' : 'closed' }}">{{ $openingStatus }}</strong></div>
              <div class="text-end"><div class="small text-muted2">Manila time</div><time id="manilaCurrentTime" class="small fw-bold">{{ now('Asia/Manila')->format('D, M j · g:i A') }}</time></div>
            </div>
            <div class="small text-muted2 text-uppercase mb-1">Weekly schedule</div>
            <div id="weeklyScheduleList">
              @foreach($scheduleDisplay as $day)
                <div class="schedule-day" data-schedule-day="{{ $day['index'] }}"><span>{{ $day['name'] }}</span><span>{{ $day['hours'] }}</span></div>
              @endforeach
            </div>
            @if($hoursLines)
              <details class="small text-muted2 mt-2">
                <summary>Hours as saved</summary>
                <ul id="rawHoursLines" class="mb-0 mt-2 ps-3">
                  @foreach($hoursLines as $line)<li>{{ $line }}</li>@endforeach
                </ul>
              </details>
            @endif
            <div class="d-flex gap-2 mt-3 pt-3 border-top" style="border-color:var(--dw-line)!important">
              <a class="btn btn-lime btn-sm flex-fill" href="tel:{{ $tel }}"><i class="bi bi-telephone-fill me-1"></i>Call Gym</a>
              <a class="btn btn-outline-lime btn-sm flex-fill" href="{{ $mapsUrl }}" target="_blank" rel="noopener"><i class="bi bi-map-fill me-1"></i>Directions</a>
            </div>
          </div>
        </div>
        <a href="#claim" class="btn btn-lime btn-sm px-3">Claim Free Pass</a>
      </div>
    </div>
  </div>
</nav>

<header class="hero" id="top">
  <div class="container hero-content">
    <div class="col-lg-9">
      <div class="hero-kicker mb-3"><i class="bi bi-geo-alt-fill me-1"></i> CALABUSO · BIÑAN · LAGUNA</div>
      <h1>Built for your <span>next rep.</span></h1>
      <p class="lead text-light mt-4 mb-4" style="max-width:610px">Real equipment. Turf underfoot. Coaches who remember your first day. Start where you are — we’ll help you get stronger.</p>
      <div class="d-flex flex-column flex-sm-row gap-2">
        <a href="#claim" class="btn btn-lime btn-lg px-4"><i class="bi bi-lightning-charge-fill me-2"></i>Claim a Free Day Pass</a>
        <a href="#rates" class="btn btn-outline-light btn-lg px-4">Explore Memberships</a>
      </div>
      <div class="hero-proof">
        <span class="proof-chip"><strong>₱80</strong> student day pass</span><span class="proof-chip"><strong>₱100</strong> walk-in</span><span class="proof-chip"><i class="bi bi-person-check text-success me-1"></i>Beginner coaching</span><span class="proof-chip"><i class="bi bi-signpost-2 text-danger me-1"></i>2F · above 7-Eleven</span>
      </div>
    </div>
  </div>
</header>

<section id="why">
  <div class="container">
    <div class="text-center mb-5 reveal"><div class="section-kicker">Your neighborhood training floor</div><h2 class="section-title mt-2">Good people. <span class="text-lime">Serious reps.</span></h2><p class="text-muted2 section-intro mt-3">A complete, welcoming place to build strength — whether it’s your first workout or your next personal best.</p></div>
    <div class="row g-3 g-lg-4">
      @foreach([['bi-person-arms-up','Coaching without the pressure','New to the gym? We’ll help you get comfortable with the equipment and your first routine.'],['bi-barbell','The gear to get after it','Free weights, strength machines, cable stations, cardio and a functional turf area.'],['bi-wallet2','Straight-up local rates','Drop in for the day, get a student rate or make it a routine with a monthly plan.']] as [$ic,$title,$text])
      <div class="col-md-4 reveal"><div class="dw-card p-4 h-100"><div class="icon-bubble mb-3"><i class="bi {{ $ic }}"></i></div><h3 class="h4">{{ $title }}</h3><p class="text-muted2 mb-0">{{ $text }}</p></div></div>
      @endforeach
    </div>
  </div>
</section>

<section id="gym" class="pt-0">
  <div class="container">
    <div class="d-flex align-items-end justify-content-between flex-wrap gap-3 mb-4 reveal"><div><div class="section-kicker">Take a look around</div><h2 class="section-title mt-2 mb-0">Inside the <span class="text-lime">gym.</span></h2></div><p class="text-muted2 mb-0">Tap a photo to take a closer look.</p></div>
    @php $zones = [
      ['Free Weights & Squat Rack','Strength starts here','equipment-1.jpg','01'],
      ['Cable & Strength Machines','Train every angle','equipment-2.jpg','02'],
      ['Technogym Cardio Zone','Find your pace','equipment-3.jpg','03'],
      ['Turf Functional Area','Move with purpose','hero-gym.jpg','04'],
    ]; @endphp
    <div class="row g-3">
      @foreach($zones as [$title,$desc,$image,$number])
      <div class="col-6 col-lg-3 reveal"><button class="facility-card w-100 p-0 text-start" type="button" data-lightbox="{{ asset('assets/images/'.$image) }}" data-caption="{{ $title }} — {{ $desc }}"><img src="{{ asset('assets/images/'.$image) }}" alt="{{ $title }}" loading="lazy"><div class="facility-copy"><small>ZONE {{ $number }}</small><h3>{{ $title }}</h3><div class="small text-white-50">{{ $desc }} <i class="bi bi-arrow-up-right ms-1"></i></div></div></button></div>
      @endforeach
    </div>
  </div>
</section>

<section id="rates" class="rate-wrap">
  <div class="container">
    <div class="text-center mb-4 reveal"><div class="section-kicker">No surprises at the counter</div><h2 class="section-title mt-2">Pick your <span class="text-lime">way to train.</span></h2><p class="text-muted2 section-intro mt-3">Choose a visit, a membership or one-on-one support. Ask us about the plan that fits your goals.</p></div>
    <div class="d-flex flex-wrap justify-content-center gap-2 mb-5" id="rateFilters">
      @foreach(['all'=>'All','walk_in'=>'Walk-In & Student','monthly'=>'Monthly','personal_training'=>'Personal Training'] as $key=>$label)<button class="filter-pill {{ $key==='all'?'active':'' }}" type="button" data-filter="{{ $key }}">{{ $label }}</button>@endforeach
    </div>
    <div class="row g-4 justify-content-center" id="planGrid">
      @forelse($plans as $plan)
      <div class="col-sm-6 col-lg-4 col-xl-3 plan-item reveal" data-category="{{ $plan->category }}">
        <div class="dw-card price-card p-4 {{ $plan->is_popular ? 'popular' : '' }}">
          @if($plan->is_popular)<span class="badge-pop">MEMBER FAVORITE</span>@endif
          <div class="small text-orange fw-bold text-uppercase mb-1">{{ \App\Models\PricingPlan::CATEGORIES[$plan->category] ?? '' }}</div>
          <h3 class="h3 mb-1">{{ $plan->name }}</h3>
          <div class="my-3"><span class="price">₱{{ number_format($plan->price, $plan->price == floor($plan->price) ? 0 : 2) }}</span> <span class="text-muted2">{{ $plan->unit }}</span></div>
          <ul class="list-unstyled mb-4">
            @foreach($plan->featureList() as $feature)<li class="mb-2 small"><i class="bi bi-check-circle-fill text-lime me-2"></i>{{ $feature }}</li>@endforeach
          </ul>
          <button type="button" class="btn {{ $plan->is_popular ? 'btn-lime' : 'btn-outline-lime' }} w-100 mt-auto select-plan" data-plan-id="{{ $plan->id }}" data-plan-name="{{ $plan->name }}" data-plan-category="{{ $plan->category }}" data-plan-price="{{ number_format($plan->price, $plan->price == floor($plan->price) ? 0 : 2) }}" data-plan-unit="{{ $plan->unit }}" aria-pressed="false">Inquire / Select Plan</button>
        </div>
      </div>
      @empty<p class="text-center text-muted2">Rates coming soon.</p>@endforelse
    </div>
  </div>
</section>

<section id="claim">
  <div class="container">
    <div class="row g-4 align-items-center justify-content-center">
      <div class="col-lg-5 reveal"><div class="section-kicker">Your first step is easy</div><h2 class="section-title mt-2">Let’s get your <span class="text-lime">first session</span> on the calendar.</h2><p class="text-muted2 mt-3">Share a few details and the team will get back to you. You can ask anything — no pressure and no experience needed.</p>
        <div class="d-flex gap-3 align-items-center mt-4"><span class="icon-bubble flex-shrink-0"><i class="bi bi-chat-heart"></i></span><div><strong>Prefer to talk?</strong><div class="text-muted2 small">Call {{ $phone }} or message the gym directly.</div></div></div>
      </div>
      <div class="col-lg-7 reveal"><div class="dw-card p-4 p-md-5">
        <h3 id="claimTitle" class="h2 mb-1">Claim your day pass</h3><p id="claimSubtitle" class="text-muted2 mb-4">We’ll help you find a good time to come in.</p>
        <div id="selectedPlanWrap" class="selected-plan-summary d-none" aria-live="polite"><span><span class="small text-muted2 d-block">Selected plan</span><strong id="selectedPlanName"></strong></span><strong id="selectedPlanPrice" class="plan-summary-price"></strong><button type="button" class="btn btn-sm btn-outline-light" id="clearPlan">Change / Clear</button></div>
        <form id="inquiryForm" method="POST" action="{{ route('inquiries.store') }}" novalidate>
          @csrf
          <input type="hidden" name="pricing_plan_id" id="pricingPlanId">
          <div class="mb-3"><label class="form-label">Full name *</label><input name="full_name" class="form-control" required maxlength="120" autocomplete="name" placeholder="Your name"></div>
          <div class="mb-3"><label class="form-label">Mobile / Messenger contact *</label><input name="contact" class="form-control" required maxlength="120" placeholder="09XX XXX XXXX or Messenger name"></div>
          <div class="row g-3 mb-3">
            <div class="col-md-6"><label class="form-label">Your goal *</label><select name="goal" class="form-select" required><option value="" selected disabled>Choose your goal</option>@foreach($goals as $goal)<option>{{ $goal }}</option>@endforeach</select></div>
            <div class="col-md-6"><label class="form-label">Preferred date / time</label><input type="datetime-local" name="preferred_at" class="form-control"></div>
          </div>
          <div class="mb-3"><label class="form-label">Anything you’d like us to know?</label><textarea name="message" rows="3" maxlength="1000" class="form-control" placeholder="New to training? Ask us about getting started."></textarea></div>
          <div id="formError" class="alert alert-danger d-none py-2"></div>
          <button id="submitBtn" class="btn btn-lime btn-lg w-100"><i class="bi bi-send-fill me-1"></i><span id="submitBtnLabel">Send My Inquiry</span></button>
          <div class="text-center text-muted2 small mt-3">Your details are only used to respond to your inquiry.</div>
        </form>
      </div></div>
    </div>
  </div>
</section>

<section id="coaches" class="pt-0">
  <div class="container">
    <div class="text-center mb-4 reveal"><div class="section-kicker">Here to help you start</div><h2 class="section-title mt-2">Good coaching makes <span class="text-lime">a difference.</span></h2><p class="text-muted2 section-intro mt-3">Friendly guidance, solid form and support that meets you where you are.</p></div>
    <div class="row g-3 justify-content-center">
      @forelse($coaches as $coach)
      <div class="col-md-6 col-lg-5 reveal"><div class="dw-card p-4 d-flex gap-3 h-100"><div class="coach-mark flex-shrink-0">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($coach->name, 0, 1)) }}</div><div><div class="section-kicker">{{ $coach->title }}</div><h3 class="h3 mt-1">{{ $coach->name }}</h3><p class="text-muted2 mb-0">{{ $coach->bio }}</p></div></div></div>
      @empty
      <div class="col-md-6 reveal"><div class="dw-card p-4"><h3 class="h4">Beginner-friendly support</h3><p class="text-muted2 mb-0">Ask the front desk about coaching and personal training when you visit.</p></div></div>
      @endforelse
    </div>
  </div>
</section>

<section id="faq" class="pt-0">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-4 reveal"><div class="section-kicker">First visit, answered</div><h2 class="section-title mt-2">Never been? <span class="text-lime">You’re good.</span></h2><p class="text-muted2 mt-3">Here are a few quick answers before you come by.</p></div>
      <div class="col-lg-8 reveal"><div class="accordion" id="faqAccordion">
        @foreach([
          ['What should I wear?','Comfortable workout clothes and clean indoor training shoes are perfect. Bring a towel and water bottle if you have them.'],
          ['Do I need a student ID for the student rate?','Yes, please bring a valid school ID so the team can confirm your student rate at the front desk.'],
          ['I’m a beginner. Will someone show me around?','Absolutely. Let the team know it’s your first visit and we’ll help you get oriented with the equipment and basic form.'],
          ['What payment methods do you accept?','Cash and GCash are convenient options at the gym. Ask the front desk about current payment availability.'],
          ['Where do I park and how do I get upstairs?','Look for the 7-Eleven at Izekiah Building in Calabuso, Biñan. Enter beside the store and head up to the 2nd floor. Street-side parking availability can vary.'],
        ] as $index=>$faq)
        <div class="accordion-item mb-2 rounded-3 overflow-hidden"><h3 class="accordion-header"><button class="accordion-button {{ $index ? 'collapsed' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#faq{{ $index }}" aria-expanded="{{ $index ? 'false' : 'true' }}">{{ $faq[0] }}</button></h3><div id="faq{{ $index }}" class="accordion-collapse collapse {{ $index ? '' : 'show' }}" data-bs-parent="#faqAccordion"><div class="accordion-body text-muted2">{{ $faq[1] }}</div></div></div>
        @endforeach
      </div></div>
    </div>
  </div>
</section>

<section id="location" class="rate-wrap">
  <div class="container">
    <div class="text-center mb-5 reveal"><div class="section-kicker">Easy to find, worth the climb</div><h2 class="section-title mt-2">Your next session is <span class="text-lime">upstairs.</span></h2></div>
    <div class="row g-4 align-items-stretch">
      <div class="col-lg-6 reveal"><div class="dw-card p-4 p-lg-5 h-100">
        <span class="badge rounded-pill border border-success-subtle text-success mb-3"><i class="bi bi-geo-alt-fill me-1"></i> Calabuso · Biñan · Laguna</span>
        <h3 class="h2">Look for the <span class="text-lime">7-Eleven.</span></h3><p class="text-muted2">{{ $s['address'] ?? '' }}</p>
        <div class="d-flex gap-3 my-4"><div class="mono text-orange fw-bold">01</div><div><strong>Find 7-Eleven</strong><div class="text-muted2 small">At Izekiah Building in Brgy. Santo Tomas (Calabuso).</div></div></div>
        <div class="d-flex gap-3 mb-4"><div class="mono text-orange fw-bold">02</div><div><strong>Enter the building</strong><div class="text-muted2 small">The gym is right beside the store entrance.</div></div></div>
        <div class="d-flex gap-3 mb-4"><div class="mono text-lime fw-bold">03</div><div><strong>Head to the 2nd floor</strong><div class="text-muted2 small">You’ve found Dynamic Workout Fitness Center.</div></div></div>
        <div class="border-top pt-3 mb-3" style="border-color:var(--dw-line)!important"><div class="small text-muted2"><i class="bi bi-clock-fill text-lime me-2"></i>{!! nl2br(e($s['hours'] ?? '')) !!}</div></div>
        <div class="d-flex gap-2 flex-wrap"><a class="btn btn-lime flex-fill" href="tel:{{ $tel }}"><i class="bi bi-telephone-fill me-1"></i>Call {{ $phone }}</a>@if($messengerUrl)<a class="btn btn-outline-lime flex-fill" href="{{ $messengerUrl }}" target="_blank" rel="noopener"><i class="bi bi-messenger me-1"></i>Messenger</a>@endif<a class="btn btn-outline-light flex-fill" href="{{ $mapsUrl }}" target="_blank" rel="noopener"><i class="bi bi-map-fill me-1"></i>Directions</a></div>
      </div></div>
      <div class="col-lg-6 reveal"><div class="map-card"><iframe src="https://www.google.com/maps?q=Santo+Tomas+Calabuso+Binan+Laguna&output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen title="Map to Dynamic Workout in Calabuso"></iframe></div></div>
    </div>
  </div>
</section>

<section id="reviews">
  <div class="container">
    <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-4 reveal"><div><div class="section-kicker">From the training floor</div><h2 class="section-title mt-2 mb-0">The crew <span class="text-lime">says it best.</span></h2></div><div class="rating-badge"><span class="stars">★★★★★</span><strong>{{ number_format($ratingAverage, 1) }}</strong><span class="text-muted2 small">member rating</span></div></div>
    <div class="row g-3 g-lg-4">
      @forelse($reviews as $review)
      <div class="col-md-4 reveal"><div class="dw-card p-4 h-100 d-flex flex-column"><div class="text-warning mb-3">@for($i=1;$i<=5;$i++)<i class="bi {{ $i <= $review->rating ? 'bi-star-fill' : 'bi-star' }}"></i>@endfor</div><p class="mb-4 flex-grow-1">“{{ $review->body }}”</p><div class="fw-bold">— {{ $review->name }}</div><div class="small text-muted2">Dynamic Workout member</div></div></div>
      @empty<p class="text-center text-muted2">Member stories coming soon.</p>@endforelse
    </div>
  </div>
</section>

<footer class="py-5">
  <div class="container">
    <div class="row g-4">
      <div class="col-md-5"><div class="d-flex gap-3 align-items-center"><img src="{{ asset('assets/images/logo.jpg') }}" alt="" width="50" height="50" class="rounded-circle"><div><div class="fw-bold fs-5 athletic">{{ $s['gym_name'] ?? 'Dynamic Workout' }}</div><div class="text-muted2 small">{{ $s['tagline'] ?? '' }}</div></div></div></div>
      <div class="col-md-4 small text-muted2"><div><i class="bi bi-clock me-1"></i>{!! nl2br(e($s['hours'] ?? '')) !!}</div><div class="mt-2"><i class="bi bi-telephone me-1"></i><a class="text-reset" href="tel:{{ $tel }}">{{ $phone }}</a></div></div>
      <div class="col-md-3 small text-muted2"><i class="bi bi-geo-alt me-1"></i>{{ $s['address'] ?? '' }}</div>
    </div>
    <hr class="my-4" style="border-color:var(--dw-line)">
    <div class="d-flex flex-column flex-md-row justify-content-between small text-muted2 gap-2"><span>Dynamic Workout Fitness Center · Calabuso, Biñan</span><a href="{{ config('app.admin_auth_enabled') ? route('login') : route('admin.dashboard') }}" class="text-muted2">{{ config('app.admin_auth_enabled') ? 'Staff sign in' : 'Admin Dashboard' }}</a></div>
  </div>
</footer>

<div class="mobile-cta"><a href="#claim" class="btn btn-lime flex-grow-1"><i class="bi bi-lightning-charge-fill me-1"></i>Claim Free Pass</a><a href="{{ $messengerUrl ?: 'tel:'.$tel }}" class="btn btn-outline-lime"><i class="bi {{ $messengerUrl ? 'bi-messenger' : 'bi-telephone-fill' }}"></i><span class="visually-hidden">Contact the gym</span></a></div>

<div class="modal fade" id="lightboxModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-xl"><div class="modal-content dw-card overflow-hidden"><img id="lightboxImage" src="" alt="" class="w-100" style="max-height:80vh;object-fit:contain;background:#080a0c"><div class="modal-footer border-0 justify-content-between"><span id="lightboxCaption" class="text-muted2"></span><button class="btn btn-outline-light" data-bs-dismiss="modal">Close</button></div></div></div></div>
<div class="modal fade" id="successModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content dw-card"><div class="modal-body text-center p-4 p-md-5"><div class="display-4 text-lime"><i class="bi bi-check-circle-fill"></i></div><h3 class="h2 mt-2">You’re in, <span id="sName"></span>!</h3><p class="text-muted2">We’ve got your inquiry. Want to speed things up? Message us now.</p><div class="d-grid gap-2"><a id="sSms" class="btn btn-lime"><i class="bi bi-chat-dots-fill me-1"></i>Send us a text</a><a id="sMsgr" class="btn btn-outline-lime d-none" target="_blank" rel="noopener"><i class="bi bi-messenger me-1"></i>Message on Messenger</a><a class="btn btn-outline-light" href="tel:{{ $tel }}"><i class="bi bi-telephone-fill me-1"></i>Call now</a><button class="btn btn-link text-muted2" data-bs-dismiss="modal">Close</button></div></div></div></div></div>
@endsection
@push('scripts')
<script>
(() => {
  const form=document.getElementById('inquiryForm');
  const button=document.getElementById('submitBtn');
  const submitLabel=document.getElementById('submitBtnLabel');
  const error=document.getElementById('formError');
  const goal=form.elements.goal;
  const planInput=document.getElementById('pricingPlanId');
  const planWrap=document.getElementById('selectedPlanWrap');
  const claimTitle=document.getElementById('claimTitle');
  const claimSubtitle=document.getElementById('claimSubtitle');
  const selectedPlanName=document.getElementById('selectedPlanName');
  const selectedPlanPrice=document.getElementById('selectedPlanPrice');
  const defaultClaim={
    title:claimTitle.textContent,
    subtitle:claimSubtitle.textContent,
    submit:submitLabel.textContent
  };

  const formatPrice=(price,unit)=>`₱${price}${unit ? ` ${unit}` : ''}`;
  const setSelectedCard=(selectedButton)=>{
    document.querySelectorAll('.select-plan').forEach(planButton=>{
      const selected=planButton===selectedButton;
      planButton.closest('.price-card').classList.toggle('selected',selected);
      planButton.textContent=selected?'Selected ✓':planButton.dataset.defaultLabel;
      planButton.setAttribute('aria-pressed',String(selected));
    });
  };
  const resetPlanSelection=()=>{
    planInput.value='';
    planWrap.classList.add('d-none');
    selectedPlanName.textContent='';
    selectedPlanPrice.textContent='';
    claimTitle.textContent=defaultClaim.title;
    claimSubtitle.textContent=defaultClaim.subtitle;
    submitLabel.textContent=defaultClaim.submit;
    setSelectedCard(null);
  };

  document.querySelectorAll('.select-plan').forEach(planButton=>{
    planButton.dataset.defaultLabel=planButton.textContent.trim();
    planButton.addEventListener('click',()=>{
      const {planId,planName,planCategory,planPrice,planUnit}=planButton.dataset;
      const price=formatPrice(planPrice,planUnit);
      planInput.value=planId;
      selectedPlanName.textContent=planName;
      selectedPlanPrice.textContent=price;
      planWrap.classList.remove('d-none');
      setSelectedCard(planButton);

      if(planCategory==='monthly'){
        claimTitle.textContent=`Inquire: ${planName}`;
        claimSubtitle.textContent=`${price}. Tell us your preferred start date and we’ll confirm availability and payment options.`;
        submitLabel.textContent=`Inquire About ${planName}`;
        goal.value='General Fitness';
      }else if(planCategory==='personal_training'){
        claimTitle.textContent=`Book ${planName}`;
        claimSubtitle.textContent=`${price}. Share your goals and preferred coaching times so our team can follow up about your coaching intake.`;
        submitLabel.textContent='Book This PT Package';
        goal.value='Personal Training';
      }else if(planCategory==='student'){
        claimTitle.textContent='Claim Your Student Rate';
        claimSubtitle.textContent=`${price}. Bring a valid student ID so the team can confirm your rate.`;
        submitLabel.textContent='Inquire About Student Rate';
        goal.value='Student Rate';
      }else{
        claimTitle.textContent='Claim Your Walk-In Pass';
        claimSubtitle.textContent=`${price}. Let us know when you’d like to come in.`;
        submitLabel.textContent='Inquire About Walk-In Pass';
        goal.value='General Fitness';
      }

      document.getElementById('claim').scrollIntoView({
        behavior:window.matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'
      });
      setTimeout(()=>form.elements.full_name.focus({preventScroll:true}),450);
    });
  });
  document.getElementById('clearPlan').addEventListener('click',resetPlanSelection);

  const scheduleData=@json($scheduleData);
  const weekdayIndices={Sun:0,Mon:1,Tue:2,Wed:3,Thu:4,Fri:5,Sat:6};
  const formatMinute=minute=>{
    const hour=Math.floor((minute%1440)/60);
    return `${hour%12||12}:${String(minute%60).padStart(2,'0')} ${hour<12?'AM':'PM'}`;
  };
  const refreshOpeningStatus=()=>{
    const now=new Date();
    const parts=Object.fromEntries(new Intl.DateTimeFormat('en-US',{
      timeZone:'Asia/Manila',
      weekday:'short',
      hour:'2-digit',
      minute:'2-digit',
      hourCycle:'h23'
    }).formatToParts(now).map(part=>[part.type,part.value]));
    const today=weekdayIndices[parts.weekday];
    const minute=Number(parts.hour)*60+Number(parts.minute);
    const schedule=scheduleData.weeklySchedule;
    const todayHours=schedule[today];
    let closingMinute=null;

    if(todayHours&&todayHours[0]<todayHours[1]&&minute>=todayHours[0]&&minute<todayHours[1]){
      closingMinute=todayHours[1];
    }else if(todayHours&&todayHours[0]>todayHours[1]&&minute>=todayHours[0]){
      closingMinute=todayHours[1];
    }else{
      const yesterdayHours=schedule[(today+6)%7];
      if(yesterdayHours&&yesterdayHours[0]>yesterdayHours[1]&&minute<yesterdayHours[1]){
        closingMinute=yesterdayHours[1];
      }
    }

    let isOpen=closingMinute!==null;
    let status=isOpen?`OPEN NOW · Closes ${formatMinute(closingMinute)}`:'';
    if(!isOpen){
      for(let offset=0;offset<=7;offset++){
        const day=(today+offset)%7;
        const dayHours=schedule[day];
        if(!dayHours||(offset===0&&dayHours[0]<=minute))continue;
        status=`CLOSED · Opens ${offset===0?'':`${['Sun','Mon','Tue','Wed','Thu','Fri','Sat'][day]} `}${formatMinute(dayHours[0])}`;
        break;
      }
      if(!status)status='CLOSED · Opening hours unavailable';
    }

    const openingStatusButton=document.getElementById('openingStatusButton');
    openingStatusButton.classList.toggle('closed',!isOpen);
    document.getElementById('openingStatusText').textContent=status;
    const scheduleStatus=document.getElementById('scheduleStatusText');
    scheduleStatus.textContent=status;
    scheduleStatus.classList.toggle('closed',!isOpen);
    document.getElementById('manilaCurrentTime').textContent=new Intl.DateTimeFormat('en-PH',{
      timeZone:'Asia/Manila',
      weekday:'short',
      month:'short',
      day:'numeric',
      hour:'numeric',
      minute:'2-digit',
      hour12:true
    }).format(now);
    document.querySelectorAll('[data-schedule-day]').forEach(row=>{
      row.classList.toggle('is-today',Number(row.dataset.scheduleDay)===today);
    });
  };
  const rawHoursList=document.getElementById('rawHoursLines');
  if(rawHoursList){
    rawHoursList.replaceChildren(...scheduleData.hoursLines.map(line=>{
      const item=document.createElement('li');
      item.textContent=line;
      return item;
    }));
  }
  refreshOpeningStatus();
  window.setInterval(refreshOpeningStatus,60000);
  window.addEventListener('pageshow',refreshOpeningStatus);
  document.addEventListener('visibilitychange',()=>{if(!document.hidden)refreshOpeningStatus()});

  document.querySelectorAll('[data-filter]').forEach(filter=>filter.addEventListener('click',()=>{
    document.querySelectorAll('[data-filter]').forEach(item=>item.classList.remove('active'));
    filter.classList.add('active');
    document.querySelectorAll('.plan-item').forEach(card=>{
      const categoryMatch=filter.dataset.filter==='walk_in'
        ?['walk_in','student'].includes(card.dataset.category)
        :filter.dataset.filter===card.dataset.category;
      const visible=filter.dataset.filter==='all'||categoryMatch;
      card.classList.toggle('d-none',!visible);
      if(visible)card.classList.add('is-visible');
    });
  }));
  document.querySelectorAll('[data-lightbox]').forEach(card=>card.addEventListener('click',()=>{
    document.getElementById('lightboxImage').src=card.dataset.lightbox;
    document.getElementById('lightboxImage').alt=card.dataset.caption;
    document.getElementById('lightboxCaption').textContent=card.dataset.caption;
    new bootstrap.Modal('#lightboxModal').show();
  }));
  form.addEventListener('submit',async event=>{
    event.preventDefault();
    error.classList.add('d-none');
    if(!form.checkValidity()){
      form.reportValidity();
      return;
    }
    button.disabled=true;
    const originalSubmitLabel=submitLabel.textContent;
    submitLabel.textContent='Sending…';
    try{
      const response=await fetch(form.action,{
        method:'POST',
        body:new FormData(form),
        headers:{
          'Accept':'application/json',
          'X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content
        }
      });
      const data=await response.json();
      if(!response.ok){
        throw new Error(data.errors?Object.values(data.errors).flat().join(' '):(data.message||'Something went wrong.'));
      }
      document.getElementById('sName').textContent=data.name.split(' ')[0];
      document.getElementById('sSms').href=data.sms;
      const messenger=document.getElementById('sMsgr');
      if(data.messenger){
        messenger.href=data.messenger;
        messenger.classList.remove('d-none');
      }else{
        messenger.classList.add('d-none');
      }
      new bootstrap.Modal('#successModal').show();
      form.reset();
      resetPlanSelection();
    }catch(exception){
      error.textContent=exception.message;
      error.classList.remove('d-none');
    }finally{
      button.disabled=false;
      if(submitLabel.textContent==='Sending…')submitLabel.textContent=originalSubmitLabel;
    }
  });
})();
</script>
@endpush
