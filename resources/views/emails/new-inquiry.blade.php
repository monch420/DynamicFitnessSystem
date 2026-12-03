<!DOCTYPE html>
<html>
<body style="margin:0;padding:0;background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="padding:24px 0;">
<tr><td align="center">
<table width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;">
  <tr><td style="background:#121417;padding:22px 28px;">
    <div style="color:#a3e635;font-size:20px;font-weight:bold;">Dynamic Workout</div>
    <div style="color:#cbd5e1;font-size:13px;margin-top:4px;">New 1-Day Pass / Membership Inquiry</div>
  </td></tr>
  <tr><td style="padding:26px 28px;color:#111827;font-size:15px;">
    <p style="margin:0 0 16px;">You have a new lead. Reach out while they're hot 🔥</p>
    <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse:collapse;">
      <tr style="background:#f9fafb;"><td width="35%"><b>Name</b></td><td>{{ $inquiry->full_name }}</td></tr>
      <tr><td><b>Contact</b></td><td>{{ $inquiry->contact }}</td></tr>
      <tr style="background:#f9fafb;"><td><b>Goal</b></td><td>{{ $inquiry->goal }}</td></tr>
      <tr><td><b>Preferred Schedule</b></td><td>{{ $inquiry->preferred_at ? $inquiry->preferred_at->format('D, M j, Y g:i A') : 'Not specified' }}</td></tr>
      <tr style="background:#f9fafb;"><td valign="top"><b>Message</b></td><td>{!! nl2br(e($inquiry->message ?: '—')) !!}</td></tr>
      <tr><td><b>Submitted</b></td><td>{{ $inquiry->created_at->format('M j, Y g:i A') }}</td></tr>
    </table>
    <p style="text-align:center;margin:28px 0 6px;">
      <a href="{{ url('/admin/dashboard') }}" style="background:#a3e635;color:#121417;text-decoration:none;font-weight:bold;padding:12px 26px;border-radius:8px;display:inline-block;">Open Leads Inbox</a>
    </p>
  </td></tr>
  <tr><td style="background:#f9fafb;padding:14px 28px;color:#6b7280;font-size:12px;text-align:center;">System Preview built for Dynamic Workout by Chino Bote</td></tr>
</table>
</td></tr></table>
</body>
</html>
