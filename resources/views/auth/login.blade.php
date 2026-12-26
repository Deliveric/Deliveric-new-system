<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sign in</title><link rel="stylesheet" href="/css/app.css"></head><body>
<form class="card login" method="post" action="/login">@csrf
<h2 style="margin-top:0">Deliver<span style="color:var(--brand)">ic</span></h2>
<label>Email</label><input type="email" name="email" value="{{ old('email') }}" required autofocus>
@error('email')<div class="err">{{ $message }}</div>@enderror
<label>Password</label><input type="password" name="password" required>
<label style="font-weight:400"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
<p><button class="btn" style="width:100%">Sign in</button></p></form></body></html>
