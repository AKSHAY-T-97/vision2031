@php
    $appName = config('app.name', 'Vision 2031');
@endphp
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', $appName)</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    @stack('head')
    <style>
        body {
            font-family: 'Space Grotesk', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }

        .navbar-brand span {
            font-weight: 600;
        }

        .card {
            border: none;
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.08);
        }
        .main-background {
            background-image: url('/background/bg3.png');
            background-size: cover;
            background-position: center center;
            background-repeat: no-repeat;
        }
        .faded-nav {
            /* opacity: 0.9 !important;  */
            background-color: rgba(255, 255, 255, 0.4) !important;
        }
        .text-primary {
            color: #ee0773 !important
        }
        /* CSS */
        .button-29 {
        align-items: center;
        appearance: none;
        background-image: radial-gradient(100% 100% at 100% 0, #5adaff 0, #5468ff 100%);
        border: 0;
        border-radius: 6px;
        box-shadow: rgba(45, 35, 66, .4) 0 2px 4px,rgba(45, 35, 66, .3) 0 7px 13px -3px,rgba(58, 65, 111, .5) 0 -3px 0 inset;
        box-sizing: border-box;
        color: #fff;
        cursor: pointer;
        display: inline-flex;
        font-family: "JetBrains Mono",monospace;
        height: 48px;
        justify-content: center;
        line-height: 1;
        list-style: none;
        overflow: hidden;
        padding-left: 16px;
        padding-right: 16px;
        position: relative;
        text-align: left;
        text-decoration: none;
        transition: box-shadow .15s,transform .15s;
        user-select: none;
        -webkit-user-select: none;
        touch-action: manipulation;
        white-space: nowrap;
        will-change: box-shadow,transform;
        font-size: 18px;
        }

        .button-29:focus {
        box-shadow: #3c4fe0 0 0 0 1.5px inset, rgba(45, 35, 66, .4) 0 2px 4px, rgba(45, 35, 66, .3) 0 7px 13px -3px, #3c4fe0 0 -3px 0 inset;
        }

        .button-29:hover {
        box-shadow: rgba(45, 35, 66, .4) 0 4px 8px, rgba(45, 35, 66, .3) 0 7px 13px -3px, #3c4fe0 0 -3px 0 inset;
        transform: translateY(-2px);
        }

        .button-29:active {
        box-shadow: #3c4fe0 0 3px 7px inset;
        transform: translateY(2px);
        }




        /* CSS */
        .button-30 {
        align-items: center;
        appearance: none;
        background-color: #FCFCFD;
        border-radius: 4px;
        border-width: 0;
        box-shadow: rgba(45, 35, 66, 0.4) 0 2px 4px,rgba(45, 35, 66, 0.3) 0 7px 13px -3px,#D6D6E7 0 -3px 0 inset;
        box-sizing: border-box;
        color: #36395A;
        cursor: pointer;
        display: inline-flex;
        font-family: "JetBrains Mono",monospace;
        height: 48px;
        justify-content: center;
        line-height: 1;
        list-style: none;
        overflow: hidden;
        padding-left: 16px;
        padding-right: 16px;
        position: relative;
        text-align: left;
        text-decoration: none;
        transition: box-shadow .15s,transform .15s;
        user-select: none;
        -webkit-user-select: none;
        touch-action: manipulation;
        white-space: nowrap;
        will-change: box-shadow,transform;
        font-size: 18px;
        }

        .button-30:focus {
        box-shadow: #D6D6E7 0 0 0 1.5px inset, rgba(45, 35, 66, 0.4) 0 2px 4px, rgba(45, 35, 66, 0.3) 0 7px 13px -3px, #D6D6E7 0 -3px 0 inset;
        }

        .button-30:hover {
        box-shadow: rgba(45, 35, 66, 0.4) 0 4px 8px, rgba(45, 35, 66, 0.3) 0 7px 13px -3px, #D6D6E7 0 -3px 0 inset;
        transform: translateY(-2px);
        }

        .button-30:active {
        box-shadow: #D6D6E7 0 3px 7px inset;
        transform: translateY(2px);
        }
    </style>
</head>

<body class="bg-light d-flex flex-column min-vh-100 main-background">
    <nav class="navbar navbar-expand-lg shadow-sm faded-nav">
        <div class="container-fluid px-5">
            <a class="navbar-brand text-primary" href="{{ route('landing') }}">
                <i class="bi bi-cpu fs-3 me-2 text-info"></i>
                <span>{{ $appName }}</span>
            </a>

            <div class="ms-auto d-flex align-items-center gap-3">
                @auth
                    <ul class="navbar-nav me-3 d-flex flex-row align-items-center gap-2">
                        <li class="nav-item"><a class="nav-link small" href="{{ route('dashboard') }}">Dashboard</a></li>
                        @if(auth()->user()->isType('inviter'))
                            <li class="nav-item"><a class="nav-link small" href="{{ route('invitations.index') }}">Invitations</a></li>
                        @endif
                        @if(auth()->user()->isType('registration_desk'))
                            <li class="nav-item"><a class="nav-link small" href="{{ route('registration.desk.index') }}">Registration Desk</a></li>
                        @endif
                        @if(auth()->user()->isType('verifier'))
                            <li class="nav-item"><a class="nav-link small" href="{{ route('verification.index') }}">Verification</a></li>
                        @endif
                        @if(auth()->user()->isType('report') || auth()->user()->isType('scanner'))
                            <li class="nav-item"><a class="nav-link small" href="{{ route('gates.index') }}">Gates</a></li>
                        @endif
                        @if(auth()->user()->isType('report'))
                            <li class="nav-item"><a class="nav-link small" href="{{ route('users.index') }}">Users</a></li>
                            <li class="nav-item"><a class="nav-link small" href="{{ route('reports.index') }}">Reports</a></li>
                        @endif
                        @if(auth()->user()->isType('print_manager'))
                            <li class="nav-item"><a class="nav-link small" href="{{ route('print-manager.index') }}">Print Manager</a></li>
                        @endif
                    </ul>

                    <span class="text-muted small text-uppercase">{{ auth()->user()->user_type }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn btn-outline-danger btn-sm">Sign out</button>
                    </form>
                @endauth
            </div>
        </div>
    </nav>

    <main class="flex-grow-1 py-4 " >
        <div class="containe-fluid px-5">
            @if (session('status'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle me-2"></i>{{ session('status') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <footer class="py-4 faded-nav">
        <div class="container text-center small text-muted">
            Powered by CDIT  • Vision 2031
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/2.1.2/sweetalert.min.js" integrity="sha512-AA1Bzp5Q0K1KanKKmvN/4d3IRKVlv9PYgwFPvm32nPO6QS8yH1HO7LbgB1pgiOxPtfeg5zEn2ba64MUcqJx6CA==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    @stack('scripts')
</body>

</html>
