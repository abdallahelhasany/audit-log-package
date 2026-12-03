<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Audit Log') · Abdallah Elhasany</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Inter+Tight:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="header">
    <div class="header-inner">
        <div class="brand">
            <span class="brand-mark">Abdallah Elhasany</span>
            <span class="brand-product">Audit Log</span>
        </div>
        <nav class="nav">
            <a href="{{ route('products.index') }}" class="{{ request()->routeIs('products.index', 'products.create', 'products.edit', 'products.history') ? 'active' : '' }}">Products</a>
            <a href="{{ route('audit.activity') }}" class="{{ request()->routeIs('audit.activity') ? 'active' : '' }}">Activity</a>
            <a href="{{ route('audit.integrity') }}" class="{{ request()->routeIs('audit.integrity') ? 'active' : '' }}">Integrity</a>
        </nav>
        <form method="post" action="{{ route('acting-as') }}" class="acting">
            @csrf
            <label for="acting_as">Acting as</label>
            <select name="user_id" id="acting_as" onchange="this.form.submit()">
                @foreach($teamMembers as $member)
                    <option value="{{ $member->id }}" @selected(auth()->id() === $member->id)>{{ $member->name }}</option>
                @endforeach
            </select>
            <noscript><button class="btn secondary small">Switch</button></noscript>
        </form>
    </div>
</header>

<main class="container">
    @if(session('status'))
        <div class="flash">{{ session('status') }}</div>
    @endif
    @yield('content')
</main>

<footer class="footer">
    <div class="footer-inner">
        <span>Abdallah Elhasany | عبدالله الحسني</span>
        <span>Audit Log package demo</span>
    </div>
</footer>
<script>document.querySelectorAll("table").forEach(function(t){var h=[].map.call(t.querySelectorAll("thead th"),function(x){return x.textContent.trim()});t.querySelectorAll("tbody tr").forEach(function(r){[].forEach.call(r.children,function(c,i){if(h[i])c.setAttribute("data-label",h[i])})});t.classList.add("stackable")})</script></body>
</html>
