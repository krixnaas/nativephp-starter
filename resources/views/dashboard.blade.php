<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Dashboard &mdash; {{ config('app.name') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-gray-100 dark:bg-gray-900 p-6">
        <div class="max-w-lg mx-auto">
            <div class="flex items-center justify-between mb-6">
                <h1 class="text-xl font-semibold text-gray-900 dark:text-white">Dashboard</h1>
                <button
                    id="logout-btn"
                    class="rounded-lg bg-gray-200 dark:bg-gray-700 px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-300 dark:hover:bg-gray-600 transition"
                >
                    Sign out
                </button>
            </div>

            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow p-6">
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Signed in as</p>
                <p id="user-name" class="font-medium text-gray-900 dark:text-white"></p>
                <p id="user-email" class="text-sm text-gray-500 dark:text-gray-400"></p>
            </div>
        </div>

        <native:bottom-nav>
            <native:bottom-nav-item
                id="home"
                icon="house.fill"
                label="Home"
                url="/dashboard"
                :active="true"
            />
            <native:bottom-nav-item
                id="explore"
                icon="magnifyingglass"
                label="Explore"
                url="/explore"
                :active="false"
            />
            <native:bottom-nav-item
                id="settings"
                icon="gearshape.fill"
                label="Settings"
                url="/settings"
                :active="false"
            />
        </native:bottom-nav>

        <script type="module">
            const token = localStorage.getItem('auth_token');

            if (!token) {
                window.location.href = '{{ route('login') }}';
            }

            axios.get('/api/auth/user')
                .then(({ data }) => {
                    document.getElementById('user-name').textContent = data.name;
                    document.getElementById('user-email').textContent = data.email;
                })
                .catch(() => {
                    localStorage.removeItem('auth_token');
                    window.location.href = '{{ route('login') }}';
                });

            document.getElementById('logout-btn').addEventListener('click', async function () {
                this.disabled = true;
                this.textContent = 'Signing out…';

                try {
                    await axios.post('/api/auth/logout');
                } finally {
                    localStorage.removeItem('auth_token');
                    window.location.href = '{{ route('login') }}';
                }
            });
        </script>
    </body>
</html>
