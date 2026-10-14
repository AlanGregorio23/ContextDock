<x-layouts.app>
    <main class="login-shell-centered">
        <div class="login-card">
            <div class="login-header">
                <div class="login-brand">
                    <div class="brand-mark" aria-hidden="true">
                        <x-icon name="shield" class="w-5 h-5 text-white" />
                    </div>
                </div>
                <h1 class="login-title">ContextDock</h1>
                <p class="login-subtitle">Accedi al tuo nodo locale</p>
            </div>

            <form method="POST" action="/login" class="login-form">
                @csrf

                @if(session('status'))
                    <div class="notice" role="status">
                        <x-icon name="check-circle" class="w-4 h-4" />
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @if($errors->any())
                    <div class="error-box" role="alert">
                        <div class="flex items-center gap-2 font-semibold">
                            <x-icon name="alert-triangle" class="w-4 h-4" />
                            <span>Errore di autenticazione</span>
                        </div>
                        <ul>
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="form-group">
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username" autofocus placeholder="nome@dominio.it">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password" placeholder="••••••••">
                </div>

                <label class="checkbox-label">
                    <input name="remember" type="checkbox" value="1">
                    <span>Ricordami su questo dispositivo</span>
                </label>

                <button class="button primary login-submit" type="submit">
                    <span>Accedi</span>
                </button>
            </form>
        </div>
    </main>
</x-layouts.app>
