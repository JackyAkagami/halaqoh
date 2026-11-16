<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk | SI Halaqoh</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 text-gray-900 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="flex flex-col items-center mb-8">
            <div class="w-14 h-14 rounded-xl bg-green-600 flex items-center justify-center font-bold text-white text-xl mb-3">MI</div>
            <h1 class="text-2xl font-bold">SI Halaqoh</h1>
            <p class="text-gray-500">MI Assa'adatul Abadiyah</p>
        </div>

        <div class="bg-white border border-gray-200 rounded-xl p-6 sm:p-8" x-data="{ show: false }">
            <h2 class="text-lg font-semibold mb-6">Masuk ke akun Anda</h2>
            @if ($errors->has('login'))
                <div class="mb-4 p-3 rounded-lg bg-red-50 text-red-600 text-sm border border-red-200">
                    {{ $errors->first('login') }}
                </div>
            @endif
            <form action="/login" method="POST" class="space-y-5">
                @csrf
                <div>
                    <label for="username" class="block text-base font-medium mb-2">Email / Nama pengguna</label>
                    <input id="username" type="text" name="username" value="{{ old('username') }}" required placeholder="Masukkan email atau nama pengguna"
                        class="w-full px-4 py-3 text-base border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500">
                </div>
                <div>
                    <label for="password" class="block text-base font-medium mb-2">Kata sandi</label>
                    <div class="relative">
                        <input id="password" :type="show ? 'text' : 'password'" name="password" required placeholder="Masukkan kata sandi"
                            class="w-full px-4 py-3 pr-28 text-base border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500">
                        <button type="button" @click="show = !show" x-text="show ? 'Sembunyikan' : 'Lihat'"
                            class="absolute inset-y-0 right-0 px-4 text-sm font-medium text-gray-500 hover:text-gray-800"></button>
                    </div>
                </div>
                <button type="submit" class="w-full py-3 text-base font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-lg transition-colors">Masuk</button>
            </form>
        </div>

        <div class="mt-6 text-center text-sm text-gray-500">
            <p class="mb-2">Mode demo, masuk sebagai:</p>
            <div class="flex flex-wrap justify-center gap-2">
                <a href="/login/quick/admin" class="px-4 py-2 rounded-lg border border-gray-300 bg-white hover:border-blue-400 font-medium text-gray-700">Admin</a>
                <a href="/login/quick/guru" class="px-4 py-2 rounded-lg border border-gray-300 bg-white hover:border-blue-400 font-medium text-gray-700">Guru</a>
                <a href="/login/quick/kepsek" class="px-4 py-2 rounded-lg border border-gray-300 bg-white hover:border-blue-400 font-medium text-gray-700">Kepala Sekolah</a>
            </div>
            <p class="text-xs text-gray-400 mt-3">Akun bawaan: <b>admin / admin1234</b> &bull; <b>guru1 / guru1234</b> &bull; <b>kepala / kepala1234</b></p>
        </div>
    </div>
</body>
</html>
