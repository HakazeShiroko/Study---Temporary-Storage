<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Campus Events Portal') | SSW3308 Lab 3</title>
    <meta name="description" content="@yield('description', 'Campus Events Portal prototype for SSW3308 Lab 3: server-rendered event pages with validated registration.')">
    {{-- Bootstrap 5.3.8 first, then the project stylesheet; both are plain files in public/. --}}
    <link rel="stylesheet" href="{{ asset('css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/custom.css') }}">
</head>
<body class="d-flex flex-column min-vh-100">
    <a class="visually-hidden-focusable d-inline-block p-3" href="#main">Skip to main content</a>

    <header>
        <nav class="navbar navbar-expand-lg portal-header" data-bs-theme="dark" aria-label="Main navigation">
            <div class="container">
                <a class="navbar-brand fw-semibold" href="{{ route('events.index') }}">Campus Events</a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#primaryNav"
                        aria-controls="primaryNav" aria-expanded="false" aria-label="Toggle main menu">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="primaryNav">
                    <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('events.index') }}#events">Events</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('events.index') }}#schedule">Schedule</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('events.index') }}#register">Register</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('organizer.events.index') }}">Organizer</a>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
    </header>

    <main id="main" class="flex-grow-1">
        @if (session('status'))
            <div class="container mt-3">
                <div class="alert alert-success mb-0" role="status">{{ session('status') }}</div>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="portal-header text-white py-4 mt-4">
        <div class="container">
            <div class="row g-3">
                <div class="col-md-8">
                    <p class="mb-1 fw-semibold">Campus Events Portal</p>
                    <p class="mb-0 small">Student prototype for SSW3308 Web Development. Questions: events@campus.edu</p>
                </div>
                <div class="col-md-4 text-md-end small">
                    <a class="link-light" href="https://laravel.com/docs/13.x"
                       target="_blank" rel="noopener">Laravel documentation</a>
                </div>
            </div>
        </div>
    </footer>

    <script src="{{ asset('js/bootstrap.bundle.min.js') }}"></script>
    {{-- Vite bundles resources/js/app.js into one module with the Lab 5 behaviours. --}}
    @vite('resources/js/app.js')
    @stack('scripts')
</body>
</html>
