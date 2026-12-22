<p>The IP address <strong>{{ $ip }}</strong> was locked out of the {{ $brand }} admin for {{ $minutes }} minutes after {{ $attempts }} failed sign-in attempts.</p>
@if($email)<p>Last email address tried: <strong>{{ $email }}</strong></p>@endif
<p>Time: {{ now()->format('j M Y, H:i T') }}</p>
<p>If this was you or a colleague, an Administrator can unlock the address under Login security: <a href="{{ $adminUrl }}">{{ $adminUrl }}</a></p>
<p>If it was not, make sure your admin accounts use two-factor authentication.</p>
