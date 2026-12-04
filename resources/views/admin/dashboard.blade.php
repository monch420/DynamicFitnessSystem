@extends('layouts.app')
@section('title', 'Gym Operations — Dynamic Workout')
@php
  $tabs = [
    ['overview','bi-grid-1x2-fill','Overview'],['front-desk','bi-qr-code-scan','Front Desk'],['members','bi-people-fill','Members'],
    ['alerts','bi-bell-fill','Renewals'],['inquiries','bi-inbox-fill','Inquiries'],['rates','bi-tags-fill','Rates'],
    ['coaches','bi-person-badge-fill','Coaches'],['reviews','bi-star-fill','Reviews'],['settings','bi-gear-fill','Settings'],
  ];
  $badgeClass = ['Active'=>'text-bg-success','Expiring Soon'=>'text-bg-warning','Expired'=>'text-bg-danger'];
@endphp
@push('head')
<style>
body{background:#0b0e12}.admin-top{background:rgba(10,12,15,.94);border-bottom:1px solid var(--dw-line);backdrop-filter:blur(16px)}.admin-nav{overflow-x:auto;scrollbar-width:thin}.admin-nav .nav-link{color:#aab3be;white-space:nowrap;border-radius:10px;font-size:.86rem}.admin-nav .nav-link:hover{color:#f8fafc;background:#171c23}.admin-nav .nav-link.active{color:#07110a;background:var(--dw-green);font-weight:800}.stat-card{border-left:3px solid var(--dw-green)}.stat-card.red{border-color:var(--dw-red)}.stat-card.gold{border-color:#eab308}.table{--bs-table-bg:transparent;--bs-table-color:#e5e7eb;--bs-table-border-color:#28303a}.table thead th{color:#95a0ad;font-size:.73rem;text-transform:uppercase;letter-spacing:.07em;white-space:nowrap}.table td{vertical-align:middle}.table>:not(caption)>*>*{padding:.85rem .75rem}.form-control,.form-select{font-size:.9rem}.admin-heading{font-size:2rem}.metric{font-size:1.55rem;font-weight:700}.contact-actions .btn{font-size:.72rem}.member-qr canvas,.member-qr img{margin:auto;max-width:100%}.table-responsive{min-height:0}@media print{body *{visibility:hidden!important}#qrPass,#qrPass *{visibility:visible!important}#qrPass{position:absolute;inset:0}.modal-footer{display:none!important}}
</style>
@endpush
@section('content')
<header class="admin-top sticky-top">
  <div class="container-fluid px-3 px-lg-4">
    <div class="d-flex align-items-center justify-content-between py-2">
      <a href="{{ route('admin.dashboard') }}" class="text-decoration-none text-reset d-flex align-items-center gap-2"><img src="{{ asset('assets/images/logo.jpg') }}" width="36" height="36" class="rounded-circle" alt=""><span class="fw-bold athletic fs-5">Dynamic Workout <span class="small text-muted2 d-none d-sm-inline">/ OPERATIONS</span></span></a>
      <div class="d-flex align-items-center gap-3"><span class="small text-muted2 d-none d-sm-inline">{{ auth()->user()?->name ?? 'Owner Preview' }}</span><a href="{{ route('home') }}" target="_blank" class="btn btn-sm btn-outline-light"><i class="bi bi-box-arrow-up-right me-1"></i>Website</a>@auth<form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-sm btn-outline-secondary" title="Log out"><i class="bi bi-box-arrow-right"></i></button></form>@endauth</div>
    </div>
    <nav class="nav admin-nav flex-nowrap gap-1 pb-2" aria-label="Gym operations">
      @foreach($tabs as [$key,$icon,$label])<a class="nav-link {{ $tab===$key?'active':'' }}" href="{{ route('admin.dashboard',['tab'=>$key]) }}"><i class="bi {{ $icon }} me-1"></i>{{ $label }}@if($key==='inquiries' && $counts['New'])<span class="badge text-bg-danger ms-1">{{ $counts['New'] }}</span>@endif</a>@endforeach
      <form method="POST" action="{{ route('admin.kiosk.enter') }}">@csrf<button class="nav-link border-0 bg-transparent"><i class="bi bi-display me-1"></i>Enter Kiosk</button></form>
    </nav>
  </div>
</header>

<main class="container-fluid px-3 px-lg-4 py-4">
  @if(session('success'))<div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button class="btn-close" data-bs-dismiss="alert"></button></div>@endif
  @if($errors->any())<div class="alert alert-danger alert-dismissible fade show"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul><button class="btn-close" data-bs-dismiss="alert"></button></div>@endif

  @if($tab==='overview')
  <div class="d-flex align-items-end justify-content-between flex-wrap gap-3 mb-4"><div><div class="section-kicker">Front desk · {{ now('Asia/Manila')->format('l, M j') }}</div><h1 class="admin-heading athletic mb-0">Today at Dynamic.</h1></div><a href="{{ route('admin.dashboard',['tab'=>'front-desk']) }}" class="btn btn-lime"><i class="bi bi-qr-code-scan me-1"></i>Open Front Desk</a></div>
  <div class="row g-3 mb-4">
    @foreach([
      ['Today’s Check-Ins',$operations['today_checkins'],'bi-person-check-fill',''],
      ['Today’s Collections','₱'.number_format($todayCollections,0),'bi-cash-stack','green'],
      ['Active Members',$operations['active_members'],'bi-people-fill',''],
      ['Expiring in 7 Days',$operations['expiring_members'],'bi-hourglass-split','gold'],
      ['New Leads',$operations['new_leads'],'bi-inbox-fill','red'],
    ] as [$label,$value,$icon,$tone])
    <div class="col-6 col-md-4 col-xl"><div class="dw-card stat-card {{ $tone }} p-3 h-100"><div class="d-flex justify-content-between"><span class="text-muted2 small">{{ $label }}</span><i class="bi {{ $icon }} text-lime"></i></div><div class="metric mt-2">{{ $value }}</div></div></div>
    @endforeach
  </div>
  <div class="row g-4">
    <div class="col-xl-7"><div class="d-flex justify-content-between align-items-center mb-2"><h2 class="h4 athletic mb-0">Renewal attention</h2><a href="{{ route('admin.dashboard',['tab'=>'alerts']) }}" class="small text-lime">View all →</a></div><div class="dw-card p-0 overflow-hidden"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Member</th><th>Plan</th><th>Expires</th><th>Action</th></tr></thead><tbody>
      @forelse($expiringMembers as $member)<tr><td><strong>{{ $member->name }}</strong><div class="small text-muted2">{{ $member->contact }}</div></td><td>{{ $member->plan?->name ?? 'Membership' }}</td><td><span class="badge {{ $member->subscriptionStatus()==='Expired'?'text-bg-danger':'text-bg-warning' }}">{{ $member->subscriptionStatus() }} · {{ $member->expires_at->format('M j') }}</span></td><td><button class="btn btn-sm btn-outline-lime renew-trigger" data-member-id="{{ $member->id }}" data-member-name="{{ $member->name }}" data-amount="{{ $monthlyPlan?->price ?? 800 }}">Renew</button></td></tr>
      @empty<tr><td colspan="4" class="text-center text-muted2 py-4">No memberships expiring in the next 7 days.</td></tr>@endforelse
    </tbody></table></div></div></div>
    <div class="col-xl-5"><div class="d-flex justify-content-between align-items-center mb-2"><h2 class="h4 athletic mb-0">Today’s activity</h2><a href="{{ route('admin.dashboard',['tab'=>'front-desk']) }}" class="small text-lime">Front desk →</a></div><div class="dw-card p-3">
      @forelse($todayCheckIns->take(7) as $checkin)<div class="d-flex justify-content-between align-items-center py-2 border-bottom" style="border-color:var(--dw-line)!important"><div><strong>{{ $checkin->visitor_name ?? 'Walk-in' }}</strong><div class="small text-muted2">{{ str_replace('_',' ',ucfirst($checkin->type)) }} · {{ $checkin->checked_in_at->copy()->timezone('Asia/Manila')->format('g:i A') }}</div></div><span class="mono small {{ $checkin->amount_paid>0?'text-lime':'text-muted2' }}">{{ $checkin->amount_paid>0?'₱'.number_format($checkin->amount_paid,0):'Member' }}</span></div>
      @empty<div class="text-muted2 text-center py-4">No check-ins recorded today.</div>@endforelse
    </div></div>
  </div>
  @endif

  @if($tab==='front-desk')
  <div class="d-flex align-items-end justify-content-between flex-wrap gap-3 mb-4"><div><div class="section-kicker">Quick entry · {{ now('Asia/Manila')->format('M j') }}</div><h1 class="admin-heading athletic mb-0">Front desk.</h1></div><form method="POST" action="{{ route('admin.kiosk.enter') }}">@csrf<button class="btn btn-outline-light"><i class="bi bi-display me-1"></i>Enter Kiosk</button></form></div>
  <div class="row g-4">
    <div class="col-xl-5">
      <div class="dw-card p-4 mb-3"><div class="section-kicker">One-tap visitor log</div><h2 class="h3 athletic mt-1">Day visit</h2><form method="POST" action="{{ route('admin.check-ins.store') }}" class="mt-3">@csrf<input type="hidden" name="type" id="walkinType" value="walk_in"><div class="mb-3"><label class="form-label">Visitor name <span class="text-muted2">(optional)</span></label><input name="visitor_name" class="form-control" placeholder="Name for the logbook"></div><div class="d-grid gap-2"><button class="btn btn-orange btn-lg" onclick="document.getElementById('walkinType').value='walk_in'"><i class="bi bi-person-walking me-2"></i>Walk-In · ₱100</button><button class="btn btn-outline-lime btn-lg" onclick="document.getElementById('walkinType').value='student'"><i class="bi bi-mortarboard-fill me-2"></i>Student · ₱80</button><button class="btn btn-outline-light" onclick="document.getElementById('walkinType').value='free_pass'"><i class="bi bi-ticket-perforated me-2"></i>1-Day Free Pass · ₱0</button></div></form></div>
      <div class="dw-card p-4"><div class="section-kicker">Member check-in</div><h2 class="h3 athletic mt-1">Scan or enter code</h2><p class="text-muted2 small">Active memberships check in free. Expired subscriptions are blocked with a renewal prompt.</p><form method="POST" action="{{ route('admin.check-ins.store') }}">@csrf<input type="hidden" name="type" value="member"><label class="form-label">Member code</label><div class="input-group"><input name="member_code" class="form-control mono text-uppercase" placeholder="DWF0001001" required autofocus><button class="btn btn-lime"><i class="bi bi-qr-code-scan me-1"></i>Check In</button></div></form></div>
    </div>
    <div class="col-xl-7"><div class="dw-card p-4 h-100"><div class="d-flex justify-content-between align-items-center mb-3"><div><div class="section-kicker">Live headcount</div><h2 class="h3 athletic mb-0">Today’s check-ins <span class="text-lime">{{ $todayCheckIns->count() }}</span></h2></div><div class="text-end"><div class="small text-muted2">Collections</div><div class="metric text-lime">₱{{ number_format($todayCollections,0) }}</div></div></div><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Time</th><th>Name</th><th>Visit type</th><th>Collected</th></tr></thead><tbody>
      @forelse($todayCheckIns as $checkin)<tr><td class="mono small">{{ $checkin->checked_in_at->copy()->timezone('Asia/Manila')->format('g:i A') }}</td><td><strong>{{ $checkin->visitor_name ?? 'Walk-in guest' }}</strong>@if($checkin->member)<div class="small text-muted2 mono">{{ $checkin->member->member_code }}</div>@endif</td><td>{{ str_replace('_',' ',ucfirst($checkin->type)) }}</td><td class="mono">{{ $checkin->amount_paid?'₱'.number_format($checkin->amount_paid,0):'—' }}</td></tr>
      @empty<tr><td colspan="4" class="text-center text-muted2 py-5">No visitors yet today. Log the first one on the left.</td></tr>@endforelse
    </tbody></table></div></div></div>
  </div>
  @endif

  @if($tab==='members')
  <div class="d-flex align-items-end justify-content-between flex-wrap gap-3 mb-4"><div><div class="section-kicker">Subscription tracker</div><h1 class="admin-heading athletic mb-0">Members.</h1></div><button class="btn btn-lime" data-bs-toggle="modal" data-bs-target="#memberModal"><i class="bi bi-person-plus-fill me-1"></i>Add Member</button></div>
  <div class="d-flex flex-wrap gap-2 mb-3">@foreach(['all'=>'All','active'=>'Active','expiring'=>'Expiring This Week','expired'=>'Expired'] as $value=>$label)<a class="filter-pill text-decoration-none {{ $memberFilter===$value?'active':'' }}" href="{{ route('admin.dashboard',['tab'=>'members','member_filter'=>$value,'member_q'=>$memberQuery]) }}">{{ $label }}</a>@endforeach</div>
  <form method="GET" class="row g-2 mb-3"><input type="hidden" name="tab" value="members"><input type="hidden" name="member_filter" value="{{ $memberFilter }}"><div class="col-md-5"><input name="member_q" class="form-control" value="{{ $memberQuery }}" placeholder="Search name, phone or member code"></div><div class="col-auto"><button class="btn btn-outline-light">Search</button></div></form>
  <div class="dw-card p-0 overflow-hidden"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Member</th><th>Member code</th><th>Plan</th><th>Period</th><th>Payment</th><th>Status</th><th></th></tr></thead><tbody>
    @forelse($members as $member)<tr><td><strong>{{ $member->name }}</strong><div class="small text-muted2">{{ $member->contact }}</div></td><td class="mono">{{ $member->member_code }}<button type="button" class="btn btn-sm btn-link text-lime p-0 ms-2 qr-trigger" data-code="{{ $member->member_code }}" data-name="{{ $member->name }}"><i class="bi bi-qr-code"></i></button></td><td>{{ $member->plan?->name ?? '—' }}</td><td class="small">{{ $member->start_date->format('M j, Y') }}<br><span class="text-muted2">to {{ $member->expires_at->format('M j, Y') }}</span></td><td class="small">₱{{ number_format($member->amount_paid,0) }}<br><span class="text-muted2">{{ $member->payment_method }}</span></td><td><span class="badge {{ $badgeClass[$member->subscriptionStatus()] }}">{{ $member->subscriptionStatus() }}</span></td><td><button class="btn btn-sm btn-outline-lime renew-trigger" data-member-id="{{ $member->id }}" data-member-name="{{ $member->name }}" data-amount="{{ $monthlyPlan?->price ?? 800 }}">Renew</button></td></tr>
    @empty<tr><td colspan="7" class="text-center text-muted2 py-5">No members match this filter.</td></tr>@endforelse
  </tbody></table></div></div><div class="mt-3">{{ $members->links('pagination::bootstrap-5') }}</div>
  @endif

  @if($tab==='alerts')
  <div class="mb-4"><div class="section-kicker">Keep good members coming back</div><h1 class="admin-heading athletic mb-1">Renewal alerts.</h1><p class="text-muted2">Members expiring within 7 days and overdue accounts. Messages are generated locally for staff to send.</p></div>
  <div class="dw-card p-0 overflow-hidden"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Member</th><th>Plan</th><th>Renewal date</th><th>Reminder</th><th></th></tr></thead><tbody>
    @forelse($alertMembers as $member)
      @php
        $renewalMessage = 'Hi '.$member->name.'! Kumusta? Friendly reminder lang that your Dynamic Workout membership '.($member->subscriptionStatus()==='Expired'?'has expired':'is expiring soon').'. We’d love to see you back when you’re ready to renew. Salamat!';
      @endphp
      <tr><td><strong>{{ $member->name }}</strong><div class="small text-muted2">{{ $member->contact }}</div></td><td>{{ $member->plan?->name ?? 'Membership' }}</td><td><span class="badge {{ $member->subscriptionStatus()==='Expired'?'text-bg-danger':'text-bg-warning' }}">{{ $member->subscriptionStatus() }}</span><div class="small text-muted2 mt-1">{{ $member->expires_at->format('M j, Y') }}</div></td><td><div class="small text-muted2" style="max-width:360px">{{ $renewalMessage }}</div></td><td class="text-nowrap"><button class="btn btn-sm btn-outline-light copy-reminder" data-message="{{ $renewalMessage }}" data-phone="{{ $member->contact }}"><i class="bi bi-copy"></i></button><a class="btn btn-sm btn-outline-lime sms-reminder" href="#" data-phone="{{ $member->contact }}" data-message="{{ $renewalMessage }}"><i class="bi bi-chat-dots"></i></a><a class="btn btn-sm btn-outline-success messenger-reminder" href="{{ !empty($s['messenger_url']) ? $s['messenger_url'] : 'https://m.me/' }}" target="_blank" rel="noopener" data-message="{{ $renewalMessage }}" title="{{ !empty($s['messenger_url']) ? 'Copy reminder and open gym Messenger' : 'Set the gym Messenger URL in Settings to link directly' }}"><i class="bi bi-messenger"></i></a><button class="btn btn-sm btn-lime renew-trigger" data-member-id="{{ $member->id }}" data-member-name="{{ $member->name }}" data-amount="{{ $monthlyPlan?->price ?? 800 }}">Renew</button></td></tr>
    @empty<tr><td colspan="5" class="text-center text-muted2 py-5">All caught up. No renewals due this week.</td></tr>@endforelse
  </tbody></table></div></div>
  @endif

  @if($tab==='inquiries')
  <div class="d-flex align-items-end justify-content-between flex-wrap gap-3 mb-4"><div><div class="section-kicker">Lead management</div><h1 class="admin-heading athletic mb-0">Inquiries.</h1></div><a href="{{ route('admin.inquiries.export') }}" class="btn btn-outline-light"><i class="bi bi-download me-1"></i>Export CSV</a></div>
  <div class="row g-3 mb-4">@foreach($counts as $label=>$value)<div class="col-6 col-lg-3"><div class="dw-card p-3"><div class="small text-muted2">{{ $label }} inquiries</div><div class="metric">{{ $value }}</div></div></div>@endforeach</div>
  <form class="row g-2 mb-3" method="GET"><input type="hidden" name="tab" value="inquiries"><div class="col-md-5"><input name="q" value="{{ $q }}" class="form-control" placeholder="Search name or contact"></div><div class="col-7 col-md-3"><select name="status" class="form-select"><option value="">All statuses</option>@foreach(\App\Models\Inquiry::STATUSES as $item)<option value="{{ $item }}" @selected($status===$item)>{{ $item }}</option>@endforeach</select></div><div class="col-5 col-md-2"><button class="btn btn-lime w-100">Filter</button></div></form>
  <div class="dw-card p-0 overflow-hidden"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Lead</th><th>Goal / Plan</th><th>Message & Notes</th><th>CRM Status</th><th>Contact</th><th></th></tr></thead><tbody>
    @forelse($inquiries as $inquiry)<tr><td><strong>{{ $inquiry->full_name }}</strong><div class="small text-muted2">{{ $inquiry->contact }}</div><div class="small text-muted2">{{ $inquiry->created_at->diffForHumans() }}</div></td><td>{{ $inquiry->goal }}<div class="small text-lime">{{ $inquiry->plan?->name }}</div></td><td style="min-width:220px;max-width:300px"><div class="small">{{ \Illuminate\Support\Str::limit($inquiry->message,80) ?: '—' }}</div><form method="POST" action="{{ route('admin.inquiries.update',$inquiry) }}" class="d-flex gap-1 mt-2">@csrf @method('PATCH')<input type="hidden" name="status" value="{{ $inquiry->status }}"><input name="notes" value="{{ $inquiry->notes }}" class="form-control form-control-sm" placeholder="Internal note"><button class="btn btn-sm btn-outline-light" title="Save note"><i class="bi bi-save"></i></button></form></td><td><form method="POST" action="{{ route('admin.inquiries.update',$inquiry) }}">@csrf @method('PATCH')<input type="hidden" name="notes" value="{{ $inquiry->notes }}"><select name="status" class="form-select form-select-sm" onchange="this.form.submit()">@foreach(\App\Models\Inquiry::STATUSES as $item)<option @selected($inquiry->status===$item)>{{ $item }}</option>@endforeach</select></form></td><td class="contact-actions text-nowrap"><a class="btn btn-sm btn-outline-light" href="tel:{{ preg_replace('/\D+/','',$inquiry->contact) }}" title="Call"><i class="bi bi-telephone"></i></a><a class="btn btn-sm btn-outline-light sms-inquiry" href="#" data-phone="{{ $inquiry->contact }}" data-name="{{ $inquiry->full_name }}"><i class="bi bi-chat-dots"></i> SMS</a><button class="btn btn-sm btn-outline-light copy-inquiry" data-name="{{ $inquiry->full_name }}"><i class="bi bi-copy"></i></button></td><td class="text-nowrap">@if(!$inquiry->member_id)<form method="POST" action="{{ route('admin.inquiries.convert',$inquiry) }}" onsubmit="return confirm('Convert {{ addslashes($inquiry->full_name) }} to a member on the monthly plan?')">@csrf<button class="btn btn-sm btn-lime"><i class="bi bi-person-check me-1"></i>Convert</button></form>@else<a href="{{ route('admin.dashboard',['tab'=>'members','member_q'=>$inquiry->contact]) }}" class="badge text-bg-success text-decoration-none">Member</a>@endif</td></tr>
    @empty<tr><td colspan="6" class="text-center text-muted2 py-5">No inquiries found.</td></tr>@endforelse
  </tbody></table></div></div><div class="mt-3">{{ $inquiries->links('pagination::bootstrap-5') }}</div>
  @endif

  @if($tab==='rates')
  <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-4"><div><div class="section-kicker">Website pricing</div><h1 class="admin-heading athletic mb-0">Plans & rates.</h1></div><button class="btn btn-lime" onclick="openPlan()"><i class="bi bi-plus-lg me-1"></i>Add Plan</button></div>
  <div class="dw-card p-0 overflow-hidden"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Order</th><th>Plan</th><th>Category</th><th>Price</th><th>Popular</th><th>Visible</th><th></th></tr></thead><tbody>
    @foreach($plans as $plan)<tr><td>{{ $plan->sort_order }}</td><td><strong>{{ $plan->name }}</strong></td><td>{{ \App\Models\PricingPlan::CATEGORIES[$plan->category] }}</td><td class="mono">₱{{ number_format($plan->price,2) }} <span class="small text-muted2">{{ $plan->unit }}</span></td><td><form method="POST" action="{{ route('admin.plans.popular',$plan) }}">@csrf @method('PATCH')<button class="btn btn-sm {{ $plan->is_popular?'btn-lime':'btn-outline-secondary' }}"><i class="bi bi-star-fill"></i></button></form></td><td>{!! $plan->is_active?'<span class="badge text-bg-success">Visible</span>':'<span class="badge text-bg-secondary">Hidden</span>' !!}</td><td class="text-nowrap"><button class="btn btn-sm btn-outline-light" onclick='openPlan(@json($plan))'><i class="bi bi-pencil"></i></button><form class="d-inline" method="POST" action="{{ route('admin.plans.destroy',$plan) }}" onsubmit="return confirm('Delete this plan?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></td></tr>@endforeach
  </tbody></table></div></div>
  <div class="modal fade" id="planModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered modal-lg"><form id="planForm" method="POST" class="modal-content dw-card">@csrf<span id="planMethod"></span><div class="modal-header border-0"><h2 class="modal-title h4 athletic" id="planTitle">Add Plan</h2><button class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body row g-3"><div class="col-md-8"><label class="form-label">Plan name</label><input name="name" id="p_name" class="form-control" required></div><div class="col-md-4"><label class="form-label">Category</label><select name="category" id="p_category" class="form-select">@foreach(\App\Models\PricingPlan::CATEGORIES as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></div><div class="col-md-4"><label class="form-label">Price</label><input type="number" step=".01" min="0" name="price" id="p_price" class="form-control" required></div><div class="col-md-4"><label class="form-label">Unit</label><input name="unit" id="p_unit" class="form-control"></div><div class="col-md-4"><label class="form-label">Display order</label><input type="number" min="0" name="sort_order" id="p_sort" class="form-control" value="0"></div><div class="col-12"><label class="form-label">Features, one per line</label><textarea name="features" id="p_features" rows="4" class="form-control"></textarea></div><div class="col-6 form-check form-switch ms-3"><input class="form-check-input" type="checkbox" name="is_popular" id="p_popular" value="1"><label class="form-check-label" for="p_popular">Popular plan</label></div><div class="col-5 form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" id="p_active" value="1" checked><label class="form-check-label" for="p_active">Visible on website</label></div></div><div class="modal-footer border-0"><button class="btn btn-lime">Save Plan</button></div></form></div></div>
  @endif

  @if($tab==='coaches')
  <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-3">
    <div><div class="section-kicker">Homepage profiles</div><h1 class="admin-heading athletic mb-0">Coaches.</h1></div>
    <button class="btn btn-lime" onclick="openCoach()"><i class="bi bi-plus-lg me-1"></i>Add Coach</button>
  </div>
  <p class="text-muted2 mb-4">Active coaches appear on the homepage in sort order. Hidden coaches stay saved here and can be made visible again.</p>
  <div class="row g-3">
    @forelse($coaches as $coach)
    <div class="col-md-6 col-xl-4">
      <article class="dw-card p-4 h-100 d-flex flex-column">
        <div class="d-flex gap-3 align-items-start">
          <div class="coach-mark flex-shrink-0">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($coach->name, 0, 1)) }}</div>
          <div class="flex-grow-1 min-w-0">
            <div class="d-flex justify-content-between align-items-center gap-2">
              <span class="badge {{ $coach->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $coach->is_active ? 'Visible' : 'Hidden' }}</span>
              <span class="small text-muted2">Order {{ $coach->sort_order }}</span>
            </div>
            <div class="section-kicker mt-2">{{ $coach->title }}</div>
            <h2 class="h3 mt-1 mb-2">{{ $coach->name }}</h2>
          </div>
        </div>
        <p class="text-muted2 mt-3 flex-grow-1">{{ $coach->bio }}</p>
        <div class="d-flex gap-2 mt-2">
          <button type="button" class="btn btn-sm btn-outline-light" onclick='openCoach(@json($coach))'><i class="bi bi-pencil me-1"></i>Edit</button>
          <form method="POST" action="{{ route('admin.coaches.destroy', $coach) }}" onsubmit="return confirm('Delete this coach profile?')">
            @csrf @method('DELETE')
            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash me-1"></i>Delete</button>
          </form>
        </div>
      </article>
    </div>
    @empty
    <div class="col-12"><div class="dw-card p-4 text-center text-muted2">No coach profiles yet. Add the first coach to display them on the homepage.</div></div>
    @endforelse
  </div>

  <div class="modal fade" id="coachModal" tabindex="-1" aria-labelledby="coachModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <form id="coachForm" method="POST" action="{{ route('admin.coaches.store') }}" class="modal-content dw-card">
        @csrf
        <span id="coachMethod"></span>
        <div class="modal-header border-0">
          <h2 class="modal-title h4 athletic" id="coachModalTitle">Add Coach</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3"><label for="coachName" class="form-label">Name</label><input id="coachName" name="name" class="form-control" maxlength="120" required></div>
          <div class="mb-3"><label for="coachTitle" class="form-label">Title</label><input id="coachTitle" name="title" class="form-control" maxlength="120" placeholder="Strength & beginner coaching" required></div>
          <div class="mb-3"><label for="coachBio" class="form-label">Bio</label><textarea id="coachBio" name="bio" class="form-control" rows="4" maxlength="600" required></textarea></div>
          <div class="mb-3"><label for="coachSortOrder" class="form-label">Homepage sort order</label><input id="coachSortOrder" name="sort_order" type="number" min="0" class="form-control" value="0"></div>
          <div class="form-check form-switch"><input id="coachActive" name="is_active" type="checkbox" value="1" class="form-check-input" checked><label for="coachActive" class="form-check-label">Visible on website</label></div>
        </div>
        <div class="modal-footer border-0"><button type="submit" class="btn btn-lime">Save Coach</button></div>
      </form>
    </div>
  </div>
  <script>
    function openCoach(coach = null) {
      const form = document.getElementById('coachForm');
      form.reset();
      form.action = coach ? @json(url('/admin/coaches')) + '/' + coach.id : @json(route('admin.coaches.store'));
      document.getElementById('coachMethod').innerHTML = coach ? '<input type="hidden" name="_method" value="PUT">' : '';
      document.getElementById('coachModalTitle').textContent = coach ? 'Edit Coach' : 'Add Coach';
      document.getElementById('coachName').value = coach?.name ?? '';
      document.getElementById('coachTitle').value = coach?.title ?? '';
      document.getElementById('coachBio').value = coach?.bio ?? '';
      document.getElementById('coachSortOrder').value = coach?.sort_order ?? 0;
      document.getElementById('coachActive').checked = coach ? Boolean(coach.is_active) : true;
      bootstrap.Modal.getOrCreateInstance(document.getElementById('coachModal')).show();
    }
  </script>
  @endif

  @if($tab==='reviews')
  <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-4"><div><div class="section-kicker">Member stories</div><h1 class="admin-heading athletic mb-0">Reviews.</h1></div><button class="btn btn-lime" onclick="openReview()"><i class="bi bi-plus-lg me-1"></i>Add Review</button></div>
  <div class="row g-3">@forelse($reviews as $review)<div class="col-md-6 col-xl-4"><div class="dw-card p-4 h-100 d-flex flex-column"><div class="text-warning">@for($i=1;$i<=5;$i++)<i class="bi {{ $i<=$review->rating?'bi-star-fill':'bi-star' }}"></i>@endfor</div><p class="my-3 flex-grow-1">“{{ $review->body }}”</p><div class="d-flex justify-content-between align-items-center"><strong>— {{ $review->name }}</strong><div><button class="btn btn-sm btn-outline-light" onclick='openReview(@json($review))'><i class="bi bi-pencil"></i></button><form class="d-inline" method="POST" action="{{ route('admin.reviews.destroy',$review) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></div></div></div></div>@empty<p class="text-muted2">No reviews yet.</p>@endforelse</div>
  <div class="modal fade" id="reviewModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form id="reviewForm" method="POST" class="modal-content dw-card">@csrf<span id="reviewMethod"></span><div class="modal-header border-0"><h2 class="modal-title h4 athletic" id="reviewTitle">Add Review</h2><button class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="mb-3"><label class="form-label">Member name</label><input name="name" id="r_name" class="form-control" required></div><div class="mb-3"><label class="form-label">Rating</label><select name="rating" id="r_rating" class="form-select">@for($i=5;$i>=1;$i--)<option value="{{ $i }}">{{ $i }} ★</option>@endfor</select></div><div class="mb-3"><label class="form-label">Review</label><textarea name="body" id="r_body" rows="4" maxlength="600" class="form-control" required></textarea></div><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_featured" value="1" id="r_featured" checked><label class="form-check-label" for="r_featured">Show on website</label></div></div><div class="modal-footer border-0"><button class="btn btn-lime">Save Review</button></div></form></div></div>
  @endif

  @if($tab==='settings')
  <div class="mb-4"><div class="section-kicker">Public profile & contact</div><h1 class="admin-heading athletic mb-0">Gym settings.</h1></div>
  <form method="POST" action="{{ route('admin.settings.update') }}" class="dw-card p-4 p-md-5" style="max-width:900px">@csrf @method('PUT')
    <h2 class="h4 athletic text-lime">Brand & location</h2><div class="row g-3 mb-4"><div class="col-md-6"><label class="form-label">Gym name</label><input name="gym_name" value="{{ old('gym_name',$s['gym_name']??'') }}" class="form-control" required></div><div class="col-md-6"><label class="form-label">Tagline</label><input name="tagline" value="{{ old('tagline',$s['tagline']??'') }}" class="form-control"></div><div class="col-12"><label class="form-label">Address</label><input name="address" value="{{ old('address',$s['address']??'') }}" class="form-control" required></div><div class="col-md-6"><label class="form-label">Google Maps link</label><input type="url" name="maps_url" value="{{ old('maps_url',$s['maps_url']??'') }}" class="form-control"></div><div class="col-md-6"><label class="form-label">Opening hours (one group per line)</label><textarea name="hours" rows="3" class="form-control" required>{{ old('hours',$s['hours']??'') }}</textarea><div class="form-text">Example: Mon–Fri: 7:00 AM – 10:00 PM</div></div></div>
    <h2 class="h4 athletic text-lime">Contact & notifications</h2><div class="row g-3 mb-4"><div class="col-md-6"><label class="form-label">Phone</label><input name="phone" value="{{ old('phone',$s['phone']??'') }}" class="form-control" required></div><div class="col-md-6"><label class="form-label">Messenger URL</label><input type="url" name="messenger_url" value="{{ old('messenger_url',$s['messenger_url']??'') }}" class="form-control"></div><div class="col-md-6"><label class="form-label">Inquiry notification email</label><input type="email" name="notify_email" value="{{ old('notify_email',$s['notify_email']??'') }}" class="form-control" required></div></div>
    <h2 class="h4 athletic text-lime">Announcement banner</h2><div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" name="promo_enabled" id="promo_enabled" value="1" @checked(($s['promo_enabled']??'0')==='1')><label class="form-check-label" for="promo_enabled">Show announcement on website</label></div><div class="mb-4"><label class="form-label">Announcement text</label><input name="promo_text" value="{{ old('promo_text',$s['promo_text']??'') }}" class="form-control" maxlength="255"></div><button class="btn btn-lime px-4">Save Settings</button>
  </form>
  @endif
</main>

@if(in_array($tab,['members','overview','alerts']))
<div class="modal fade" id="memberModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered modal-lg"><form method="POST" action="{{ route('admin.members.store') }}" class="modal-content dw-card">@csrf<div class="modal-header border-0"><h2 class="modal-title h4 athletic">Add member</h2><button class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body row g-3"><div class="col-md-6"><label class="form-label">Member name</label><input name="name" class="form-control" required></div><div class="col-md-6"><label class="form-label">Phone / Messenger</label><input name="contact" class="form-control" required></div><div class="col-md-6"><label class="form-label">Monthly plan</label><select name="pricing_plan_id" id="memberPlan" class="form-select" required><option value="">Select a plan</option>@foreach($plans->where('category','monthly') as $plan)<option value="{{ $plan->id }}" data-price="{{ $plan->price }}">{{ $plan->name }} — ₱{{ number_format($plan->price,0) }}</option>@endforeach</select></div><div class="col-md-6"><label class="form-label">Amount paid (₱)</label><input type="number" name="amount_paid" id="memberAmount" step=".01" min="0" class="form-control" value="{{ $monthlyPlan?->price ?? 0 }}" required></div><div class="col-md-4"><label class="form-label">Start date</label><input type="date" name="start_date" class="form-control" value="{{ now('Asia/Manila')->toDateString() }}" required></div><div class="col-md-4"><label class="form-label">Expires on</label><input type="date" name="expires_at" class="form-control" value="{{ now('Asia/Manila')->addDays(30)->toDateString() }}" required></div><div class="col-md-4"><label class="form-label">Payment method</label><select name="payment_method" class="form-select"><option>Cash</option><option>GCash</option><option>Bank</option></select></div><div class="col-12"><label class="form-label">Notes</label><textarea name="notes" rows="2" class="form-control"></textarea></div></div><div class="modal-footer border-0"><button class="btn btn-lime">Create Member & Record Payment</button></div></form></div></div>
<div class="modal fade" id="renewModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form id="renewForm" method="POST" class="modal-content dw-card">@csrf<div class="modal-header border-0"><h2 class="modal-title h4 athletic">Renew membership</h2><button class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="alert alert-success py-2" id="renewMemberName"></div><div class="mb-3"><label class="form-label">Monthly plan</label><select name="pricing_plan_id" id="renewPlan" class="form-select" required>@foreach($plans->where('category','monthly') as $plan)<option value="{{ $plan->id }}" data-price="{{ $plan->price }}">{{ $plan->name }} — ₱{{ number_format($plan->price,0) }}</option>@endforeach</select></div><div class="mb-3"><label class="form-label">Amount paid (₱)</label><input name="amount_paid" id="renewAmount" type="number" step=".01" min="0" class="form-control" required></div><div class="mb-3"><label class="form-label">Payment method</label><select name="payment_method" class="form-select"><option>Cash</option><option>GCash</option><option>Bank</option></select></div><div><label class="form-label">Notes</label><input name="notes" class="form-control"></div><div class="form-text mt-2">Adds 30 days to the current expiry, or starts today if already expired.</div></div><div class="modal-footer border-0"><button class="btn btn-lime">Record Renewal</button></div></form></div></div>
<div class="modal fade" id="qrPass" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content dw-card"><div class="modal-header border-0"><h2 class="modal-title h4 athletic">Member QR Pass</h2><button class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body text-center"><div id="qrName" class="fw-bold fs-5"></div><div id="qrCodeLabel" class="mono text-muted2 small mt-1"></div><div id="memberQr" class="member-qr bg-white rounded-3 p-3 d-inline-block my-3"></div><div class="small text-muted2">Present this pass at the front desk for check-in.</div></div><div class="modal-footer border-0"><button class="btn btn-outline-light" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print Pass</button><button class="btn btn-lime" data-bs-dismiss="modal">Done</button></div></div></div></div>
@endif

@if(in_array($tab,['rates','reviews']))
<script>
const plansBase=@json(url('/admin/plans')),reviewsBase=@json(url('/admin/reviews'));
function openPlan(plan){const form=document.getElementById('planForm');document.getElementById('planTitle').textContent=plan?'Edit plan':'Add plan';form.action=plan?plansBase+'/'+plan.id:plansBase;document.getElementById('planMethod').innerHTML=plan?'<input type="hidden" name="_method" value="PUT">':'';document.getElementById('p_name').value=plan?.name||'';document.getElementById('p_category').value=plan?.category||'walk_in';document.getElementById('p_price').value=plan?.price||'';document.getElementById('p_unit').value=plan?.unit||'';document.getElementById('p_sort').value=plan?.sort_order??0;document.getElementById('p_features').value=plan?.features||'';document.getElementById('p_popular').checked=!!plan?.is_popular;document.getElementById('p_active').checked=plan?!!plan.is_active:true;new bootstrap.Modal('#planModal').show()}
function openReview(review){const form=document.getElementById('reviewForm');document.getElementById('reviewTitle').textContent=review?'Edit review':'Add review';form.action=review?reviewsBase+'/'+review.id:reviewsBase;document.getElementById('reviewMethod').innerHTML=review?'<input type="hidden" name="_method" value="PUT">':'';document.getElementById('r_name').value=review?.name||'';document.getElementById('r_rating').value=review?.rating||5;document.getElementById('r_body').value=review?.body||'';document.getElementById('r_featured').checked=review?!!review.is_featured:true;new bootstrap.Modal('#reviewModal').show()}
</script>
@endif
@if(in_array($tab,['members','overview','alerts']))
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
document.getElementById('memberPlan')?.addEventListener('change',event=>{const price=event.target.selectedOptions[0]?.dataset.price;if(price)document.getElementById('memberAmount').value=price});
document.getElementById('renewPlan')?.addEventListener('change',event=>{const price=event.target.selectedOptions[0]?.dataset.price;if(price)document.getElementById('renewAmount').value=price});
document.querySelectorAll('.renew-trigger').forEach(button=>button.addEventListener('click',()=>{document.getElementById('renewForm').action=@json(url('/admin/members'))+'/'+button.dataset.memberId+'/renew';document.getElementById('renewMemberName').textContent='Renewing: '+button.dataset.memberName;document.getElementById('renewAmount').value=button.dataset.amount;new bootstrap.Modal('#renewModal').show()}));
document.querySelectorAll('.qr-trigger').forEach(button=>button.addEventListener('click',()=>{document.getElementById('qrName').textContent=button.dataset.name;document.getElementById('qrCodeLabel').textContent=button.dataset.code;document.getElementById('memberQr').innerHTML='';new QRCode(document.getElementById('memberQr'),{text:button.dataset.code,width:220,height:220,colorDark:'#0a0c0f',colorLight:'#ffffff',correctLevel:QRCode.CorrectLevel.M});new bootstrap.Modal('#qrPass').show()}));
</script>
@endif
@if($tab==='alerts')
<script>
document.querySelectorAll('.copy-reminder').forEach(button=>button.addEventListener('click',async()=>{await navigator.clipboard.writeText(button.dataset.message);button.innerHTML='<i class="bi bi-check2"></i>';setTimeout(()=>button.innerHTML='<i class="bi bi-copy"></i>',1400)}));
document.querySelectorAll('.sms-reminder').forEach(link=>link.href='sms:'+link.dataset.phone.replace(/\D/g,'')+'?body='+encodeURIComponent(link.dataset.message));
document.querySelectorAll('.messenger-reminder').forEach(link=>link.addEventListener('click',()=>navigator.clipboard.writeText(link.dataset.message)));
</script>
@endif
@if($tab==='inquiries')
<script>
const smsPhone=@json(preg_replace('/\D+/','',$s['phone']??''));
document.querySelectorAll('.sms-inquiry').forEach(link=>link.addEventListener('click',event=>{event.preventDefault();const text='Hi '+link.dataset.name+'! Thanks for reaching out to Dynamic Workout. We received your inquiry and would love to help you get started. When would be a good time to visit?';window.location.href='sms:'+link.dataset.phone.replace(/\D/g,'')+'?body='+encodeURIComponent(text)}));
document.querySelectorAll('.copy-inquiry').forEach(button=>button.addEventListener('click',async()=>{const text='Hi '+button.dataset.name+'! Thanks for reaching out to Dynamic Workout. We received your inquiry and would love to help you get started. When would be a good time to visit?';await navigator.clipboard.writeText(text);button.innerHTML='<i class="bi bi-check2"></i>';setTimeout(()=>button.innerHTML='<i class="bi bi-copy"></i>',1200)}));
</script>
@endif
@endsection
